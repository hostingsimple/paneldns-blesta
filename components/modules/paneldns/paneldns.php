<?php
/**
 * PanelDNS Blesta Provisioning Module
 *
 * Connects to the PanelDNS Reseller API (/api/v1) using a reseller Bearer
 * token to sell DNS sub-client accounts as Blesta products. One Blesta
 * "server row" = one PanelDNS reseller account (base URL + API token).
 *
 * When a Blesta client orders a product, a sub-client is created under the
 * reseller's PanelDNS organisation. The reseller's Blesta admin installs this
 * module and connects it with an API token from Settings → API Tokens in their
 * PanelDNS dashboard (scopes: sub_clients:read/write, zones:read/write, records:read/write).
 *
 * Lifecycle mapping:
 *   addService()           → POST /api/v1/sub-clients
 *   suspendService()       → PATCH /api/v1/sub-clients/{id}  {status: "suspended"}
 *   unsuspendService()     → PATCH /api/v1/sub-clients/{id}  {status: "active"}
 *   cancelService()        → DELETE /api/v1/sub-clients/{id}  (or suspend+grace if configured)
 *   changeServicePackage() → PATCH /api/v1/sub-clients/{id}  {zone_limit, max_records}
 *
 * Client tab: full embedded DNS manager (zone list, record editor, DNSSEC, import/export).
 * Admin tab:  sub-client detail + zone list + re-sync + resend welcome email, and an
 *             explicit "link existing sub-client by ID" action for unlinked services.
 * Cron tasks: daily drift sync; daily grace-period expiry termination.
 *
 * SEC-LINK-01 (account linking): a Blesta service is only ever bound to the PanelDNS
 * sub-client whose PanelDNS-issued ID is stored in that service's sub_client_id field.
 * That field is written by exactly two paths: addService() after PanelDNS creates a NEW
 * sub-client, and the admin-only link action in tabAdminActions(). Nothing links by
 * email or by any value from $vars — billing systems do not verify client emails, and
 * $vars on an order carries the customer's own form input.
 *
 * The release version is config.json's "version" (UA-VERSION-01); it is not repeated here.
 *
 * @link    https://paneldns.com
 */

use Blesta\Core\Util\Input\Fields\InputFields;

class Paneldns extends Module
{
    /** @var string[] Allowed DNS record types (enforced server-side) */
    private const ALLOWED_RECORD_TYPES = [
        'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA',
        'PTR', 'TLSA', 'SSHFP', 'HTTPS', 'NAPTR',
    ];

    /** IMPORT-API-01: PanelDNS's limit for POST /zones/{id}/import (`zone_file` max:51200). */
    private const IMPORT_MAX_CHARS = 51200;

    public function __construct()
    {
        // BLESTA-LOAD-04: $this->Input is used throughout (row and service validation,
        // every setErrors()) but was never loaded, so the first validation fataled on a
        // null. Blesta's module template and stock modules load it here.
        Loader::loadComponents($this, ['Input']);
        $this->loadConfig(dirname(__FILE__) . DS . 'config.json');
        Language::loadLang('paneldns', null, dirname(__FILE__) . DS . 'language' . DS);
    }

    // =========================================================================
    // Module row management (Blesta calls these for the "Servers" admin screen)
    // =========================================================================

    public function manageModule($module, array &$vars): string
    {
        $this->view = $this->moduleView('manage_module');
        $this->view->set('module', $module);
        $this->view->set('vars', $vars);
        return $this->view->fetch();
    }

    public function manageAddRow(array &$vars): string
    {
        $this->view = $this->moduleView('manage_add_row');
        $this->view->set('vars', $vars);
        return $this->view->fetch();
    }

    public function manageEditRow($module_row, array &$vars): string
    {
        if (empty($vars)) {
            $vars = [
                'name'         => $module_row->meta->name         ?? '',
                'base_url'     => $module_row->meta->base_url     ?? '',
                'api_token'    => $module_row->meta->api_token    ?? '',
                'ns1_hostname' => $module_row->meta->ns1_hostname ?? '',
                'ns2_hostname' => $module_row->meta->ns2_hostname ?? '',
                'ns3_hostname' => $module_row->meta->ns3_hostname ?? '',
                'ns4_hostname' => $module_row->meta->ns4_hostname ?? '',
                'soa_email'    => $module_row->meta->soa_email    ?? '',
            ];
        }
        $this->view = $this->moduleView('manage_edit_row');
        $this->view->set('module_row', $module_row);
        $this->view->set('vars', $vars);
        return $this->view->fetch();
    }

    public function addModuleRow(array &$vars): array
    {
        // SEC: ns1–ns4 and soa_email are informational, not secrets — not encrypted.
        $meta_fields = [
            'name', 'base_url', 'api_token',
            'ns1_hostname', 'ns2_hostname', 'ns3_hostname', 'ns4_hostname',
            'soa_email',
        ];
        $encrypted = ['api_token'];

        $this->Input->setRules($this->getModuleRowRules($vars));

        if ($this->Input->validates($vars)) {
            $meta = [];
            foreach ($meta_fields as $field) {
                $meta[] = [
                    'key'       => $field,
                    'value'     => $vars[$field] ?? '',
                    'encrypted' => in_array($field, $encrypted, true) ? 1 : 0,
                ];
            }
            return $meta;
        }

        return [];
    }

    public function editModuleRow($module_row, array &$vars): array
    {
        return $this->addModuleRow($vars);
    }

    private function getModuleRowRules(array &$vars): array
    {
        return [
            'name' => [
                'empty' => [
                    'rule'    => 'isEmpty',
                    'negate'  => true,
                    'message' => Language::_('paneldns.!error.name.empty', true),
                ],
            ],
            'base_url' => [
                'empty' => [
                    'rule'    => 'isEmpty',
                    'negate'  => true,
                    'message' => Language::_('paneldns.!error.base_url.empty', true),
                ],
                'format' => [
                    'rule'    => [[$this, 'validateBaseUrl']],
                    'message' => Language::_('paneldns.!error.base_url.format', true),
                ],
            ],
            'api_token' => [
                'empty' => [
                    'rule'    => 'isEmpty',
                    'negate'  => true,
                    'message' => Language::_('paneldns.!error.api_token.empty', true),
                ],
                'valid' => [
                    'rule'    => [[$this, 'validateCredentials'], $vars['base_url'] ?? ''],
                    'message' => Language::_('paneldns.!error.api_token.invalid', true),
                ],
            ],
        ];
    }

    public function validateBaseUrl(string $url): bool
    {
        return str_starts_with(trim($url), 'https://') || str_starts_with(trim($url), 'http://');
    }

    public function validateCredentials(string $token, string $baseUrl): bool
    {
        if (empty($token) || empty($baseUrl)) {
            return false;
        }
        try {
            $api  = $this->makeApi($baseUrl, $token);
            $resp = $api->getLicenceStatus();
            return $resp['ok'] && $resp['status'] === 200;
        } catch (Throwable $e) {
            return false;
        }
    }

    // =========================================================================
    // Package fields — zone_limit, max_records, welcome email, NS overrides, etc.
    // =========================================================================

    /**
     * Package fields shown when an admin configures a Blesta product.
     *
     * zone_limit and max_records are sent to PanelDNS on provisioning.
     * send_welcome_email, ns1–ns4 overrides, soa_email, auto_create_zone,
     * auto_delete_zone, and grace_period control provisioning behaviour.
     * 0 on limits = inherit the reseller org-level limit.
     */
    public function getPackageFields($vars = null, $package = null): InputFields
    {
        Loader::loadHelpers($this, ['Form', 'Html']);

        $fields = new InputFields();

        // Zone limit
        $zoneLimitLabel = $fields->label(
            Language::_('paneldns.package_fields.zone_limit', true),
            'zone_limit'
        );
        $zoneLimitLabel->attach(
            $fields->fieldText(
                'meta[zone_limit]',
                $this->Html->ifSet($vars->meta['zone_limit'], '0'),
                ['id' => 'zone_limit', 'type' => 'number', 'min' => '0', 'max' => '10000']
            )
        );
        $fields->setField($zoneLimitLabel);

        // Max records per zone
        $maxRecordsLabel = $fields->label(
            Language::_('paneldns.package_fields.max_records', true),
            'max_records'
        );
        $maxRecordsLabel->attach(
            $fields->fieldText(
                'meta[max_records]',
                $this->Html->ifSet($vars->meta['max_records'], '0'),
                ['id' => 'max_records', 'type' => 'number', 'min' => '0', 'max' => '100000']
            )
        );
        $fields->setField($maxRecordsLabel);

        // Send welcome email on provision
        $welcomeLabel = $fields->label(
            Language::_('paneldns.package_fields.send_welcome_email', true),
            'send_welcome_email'
        );
        $welcomeLabel->attach(
            $fields->fieldCheckbox(
                'meta[send_welcome_email]',
                '1',
                $this->Html->ifSet($vars->meta['send_welcome_email'], '1') === '1',
                ['id' => 'send_welcome_email']
            )
        );
        $fields->setField($welcomeLabel);

        // NS hostname overrides for welcome email
        foreach ([1, 2, 3, 4] as $n) {
            $nsKey   = "ns{$n}_hostname";
            $nsLabel = $fields->label(
                Language::_("paneldns.package_fields.{$nsKey}", true),
                $nsKey
            );
            $nsLabel->attach(
                $fields->fieldText(
                    "meta[{$nsKey}]",
                    $this->Html->ifSet($vars->meta[$nsKey], ''),
                    ['id' => $nsKey, 'maxlength' => '253']
                )
            );
            $fields->setField($nsLabel);
        }

        // SOA email for welcome email
        $soaLabel = $fields->label(
            Language::_('paneldns.package_fields.soa_email', true),
            'pkg_soa_email'
        );
        $soaLabel->attach(
            $fields->fieldText(
                'meta[soa_email]',
                $this->Html->ifSet($vars->meta['soa_email'], ''),
                ['id' => 'pkg_soa_email', 'maxlength' => '254']
            )
        );
        $fields->setField($soaLabel);

        // Auto-create DNS zone when domain is ordered
        $autoCreateLabel = $fields->label(
            Language::_('paneldns.package_fields.auto_create_zone', true),
            'auto_create_zone'
        );
        $autoCreateLabel->attach(
            $fields->fieldCheckbox(
                'meta[auto_create_zone]',
                '1',
                $this->Html->ifSet($vars->meta['auto_create_zone'], '1') === '1',
                ['id' => 'auto_create_zone']
            )
        );
        $fields->setField($autoCreateLabel);

        // Auto-delete DNS zone when domain expires/is removed
        $autoDeleteLabel = $fields->label(
            Language::_('paneldns.package_fields.auto_delete_zone', true),
            'auto_delete_zone'
        );
        $autoDeleteLabel->attach(
            $fields->fieldCheckbox(
                'meta[auto_delete_zone]',
                '1',
                $this->Html->ifSet($vars->meta['auto_delete_zone'], '0') === '1',
                ['id' => 'auto_delete_zone']
            )
        );
        $fields->setField($autoDeleteLabel);

        // Grace period before permanent deletion after cancellation
        $graceLabel = $fields->label(
            Language::_('paneldns.package_fields.grace_period', true),
            'grace_period'
        );
        $graceLabel->attach(
            $fields->fieldText(
                'meta[grace_period]',
                $this->Html->ifSet($vars->meta['grace_period'], '0'),
                ['id' => 'grace_period', 'type' => 'number', 'min' => '0', 'max' => '365']
            )
        );
        $fields->setField($graceLabel);

        return $fields;
    }

    public function getPackageRules(array $vars): array
    {
        return [
            'meta[zone_limit]' => [
                'format' => [
                    'rule'    => 'isNaturalNumber',
                    'message' => Language::_('paneldns.!error.zone_limit.format', true),
                ],
            ],
            'meta[max_records]' => [
                'format' => [
                    'rule'    => 'isNaturalNumber',
                    'message' => Language::_('paneldns.!error.max_records.format', true),
                ],
            ],
            'meta[grace_period]' => [
                'format' => [
                    // GRACE-01: 0–365 days; isNaturalNumber covers 0+; additional max check via regex.
                    'rule'    => [[$this, 'validateGracePeriod']],
                    'message' => Language::_('paneldns.!error.grace_period.format', true),
                    'if_set'  => true,
                ],
            ],
        ];
    }

    public function validateGracePeriod($value): bool
    {
        if (!is_numeric($value)) return false;
        $v = (int) $value;
        return $v >= 0 && $v <= 365;
    }

    public function addPackage(array $vars = null): void {}
    public function editPackage($package = null, array $vars = null): void {}

    // =========================================================================
    // Service fields — stored per provisioned service
    // =========================================================================

    public function getServiceFields($vars = null, $package = null): InputFields
    {
        Loader::loadHelpers($this, ['Html']);

        $fields = new InputFields();

        $idLabel = $fields->label(Language::_('paneldns.service_fields.sub_client_id', true), 'sub_client_id');
        $idLabel->attach($fields->fieldText(
            'sub_client_id',
            $this->Html->ifSet($vars->sub_client_id),
            ['id' => 'sub_client_id', 'readonly' => 'readonly']
        ));
        $fields->setField($idLabel);

        $emailLabel = $fields->label(Language::_('paneldns.service_fields.sub_client_email', true), 'sub_client_email');
        $emailLabel->attach($fields->fieldText(
            'sub_client_email',
            $this->Html->ifSet($vars->sub_client_email),
            ['id' => 'sub_client_email']
        ));
        $fields->setField($emailLabel);

        // GRACE-01: deadline date stored here after cancellation if grace_period > 0.
        $graceDeadlineLabel = $fields->label(
            Language::_('paneldns.service_fields.grace_period_deadline', true),
            'grace_period_deadline'
        );
        $graceDeadlineLabel->attach($fields->fieldText(
            'grace_period_deadline',
            $this->Html->ifSet($vars->grace_period_deadline, ''),
            ['id' => 'grace_period_deadline', 'readonly' => 'readonly', 'placeholder' => 'YYYY-MM-DD or empty']
        ));
        $fields->setField($graceDeadlineLabel);

        return $fields;
    }

    // =========================================================================
    // Service lifecycle
    // =========================================================================

    /**
     * Provision a new PanelDNS sub-client.
     *
     * Always creates a NEW sub-client (SEC-LINK-01). It never attaches the service to
     * an existing PanelDNS sub-client, whatever $vars contains: Blesta documents $vars
     * as "user supplied info", and on a client order it is the customer's own form
     * input. To bind an existing sub-client to a service, an admin uses the explicit
     * "Link existing sub-client" action on the service's PanelDNS admin tab.
     *
     * Sends welcome email with SSO link if send_welcome_email package option is set.
     * Fetches legal/consent version and includes it in the create payload.
     *
     * BLESTA-SIG-01: the signature MUST match Module::addService(). It previously read
     * ($package, $service, $vars, ...), which shifted every argument by one: $vars
     * received the parent package, so 'use_module' was never seen.
     */
    public function addService($package, array $vars = null, $parent_package = null, $parent_service = null, $status = 'pending')
    {
        $vars = (array) $vars;

        // No-provision path: the admin unticked "use module", or this is a pending /
        // in_review order (Blesta forces use_module=false for those, so customers reach
        // this branch with their own order-form input).
        //
        // SEC-LINK-01: sub_client_id is deliberately NOT taken from $vars here. Storing
        // a caller-supplied ID would bind this service — and, through the client tab and
        // SSO, this customer — to whichever sub-client that ID names. The service starts
        // unlinked; addService() with use_module=true creates its sub-client, or an admin
        // links an existing one explicitly from the admin tab.
        if (($vars['use_module'] ?? '') !== 'true') {
            return [
                ['key' => 'sub_client_id',         'value' => '',                                       'encrypted' => 0],
                ['key' => 'sub_client_email',      'value' => (string) ($vars['sub_client_email'] ?? ''), 'encrypted' => 0],
                ['key' => 'grace_period_deadline', 'value' => '',                                       'encrypted' => 0],
            ];
        }

        $row = $this->getModuleRow();
        if (!$row) {
            $this->Input->setErrors(['module' => ['no_server' => 'No PanelDNS server is configured.']]);
            return;
        }

        $api = $this->makeApiFromRow($row);

        // LICENCE-BLESTA-01: gate provisioning on an active PanelDNS subscription.
        //
        // Only addService() is gated. suspendService, unsuspendService, cancelService
        // and every read path stay open deliberately: an expired subscription must not
        // strand existing customers or block an orderly wind-down. It is also checked
        // AFTER the no-provision early return above, and the admin-tab "link existing
        // sub-client" action is not gated, so attaching an existing sub-client keeps
        // working while provisioning is locked.
        require_once dirname(__FILE__) . DS . 'apis' . DS . 'PanelDnsLicenceCheck.php';
        $licenceError = PanelDnsLicenceCheck::gateOrError($api);
        if ($licenceError !== null) {
            $this->Input->setErrors(['module' => ['licence' => $licenceError]]);
            return;
        }

        // Derive sub-client name + email from the Blesta client record. Blesta passes
        // client_id, not a client array, so the record is loaded here.
        //
        // The email is customer-controlled (Blesta does not verify it). That is safe
        // ONLY because it is used to CREATE a new sub-client — PanelDNS rejects a
        // duplicate within the reseller org and never hands back an existing account.
        // It must never be used to look up or select an existing PanelDNS record.
        $client    = $this->loadBlestaClient($vars);
        $email     = trim((string) (($vars['sub_client_email'] ?? '') !== '' ? $vars['sub_client_email'] : ($client['email'] ?? '')));
        $firstName = $client['first_name'] ?? '';
        $lastName  = $client['last_name']  ?? '';
        $company   = $client['company']    ?? '';
        // PHP8-PARSE-01: the inner fallback MUST stay parenthesised. Written as
        // `$a ? $b : $c ?: $d` this is an unparenthesised nested ternary, which PHP 8
        // rejects at COMPILE time - so the whole module file failed to parse and every
        // Blesta hook into it fatalled, on every PHP 8 release. Blesta 5 requires PHP 8.
        $name      = $vars['sub_client_name'] ?? (
            !empty($company)
                ? $company
                : (trim("{$firstName} {$lastName}") ?: $email)
        );

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->Input->setErrors(['sub_client_email' => ['format' => Language::_('paneldns.!error.sub_client_email.format', true)]]);
            return;
        }

        // SEC-LINK-01: the former IDEMPOTENT-01 branch lived here. When $vars carried a
        // numeric sub_client_id it PATCHed THAT sub-client to active and stored its ID on
        // this service — so an order whose input named another customer's (sequential,
        // guessable) sub-client ID reactivated and took over that sub-client. Removed:
        // this method always creates. Re-activation is unsuspendService()'s job, and an
        // existing sub-client is attached only by the explicit admin-tab link action.

        $payload = [
            'name'        => $name,
            'email'       => $email,
            'zone_limit'  => (int) ($package->meta->zone_limit  ?? 0),
            'max_records' => (int) ($package->meta->max_records ?? 0),
        ];

        // Optional password — omit for SSO-only accounts.
        if (!empty($vars['sub_client_password'])) {
            $payload['password'] = $vars['sub_client_password'];
        }

        // GDPR-01 / CONSENT-API-01: stamp consent at creation.
        $payload += $this->consentFields($api);

        $resp = $api->createSubClient($payload);

        if (!$resp['ok']) {
            // SEC-LINK-02: an email collision is reported to the admin and provisioning
            // stops. Never retry with a modified email, and never look the existing
            // account up to link it — that is exactly the takeover this prevents.
            $this->Input->setErrors(['api' => ['create' => $this->createFailureMessage($resp, $email)]]);
            return;
        }

        $subClientId = (int) ($resp['data']['id'] ?? 0);
        if ($subClientId <= 0) {
            $this->Input->setErrors(['api' => ['no_id' => 'PanelDNS returned success but no sub-client ID. See module log.']]);
            return;
        }

        // NS-STORE-01: fetch org nameservers after creation and store in service notes.
        // NS-EFFECTIVE-01: `effective` (3.152.0+), else `nameservers` on an older server.
        $storedNs = '';
        try {
            $storedNs = implode(',', $api->orgNameservers());
        } catch (Throwable $e) {
            // Non-fatal.
        }

        // Send welcome email if package option is set.
        $sendWelcome = ($package->meta->send_welcome_email ?? '1') === '1';
        if ($sendWelcome) {
            $this->sendWelcomeEmail($api, $subClientId, $email, $name, $package, $row, $storedNs);
        }

        return [
            ['key' => 'sub_client_id',        'value' => (string) $subClientId, 'encrypted' => 0],
            ['key' => 'sub_client_email',      'value' => $email,                'encrypted' => 0],
            ['key' => 'grace_period_deadline', 'value' => '',                    'encrypted' => 0],
        ];
    }

    /**
     * GDPR-01 / CONSENT-API-01: the create-payload fields that make PanelDNS record consent.
     *
     * PanelDNS records it only when the create carries both `terms_acknowledged` and
     * `terms_version` (SubClientController::store). The module sent `consent_version`,
     * which PanelDNS ignores, so no sub-client it created had consent recorded. The
     * version is GET /api/v1/legal-version's top-level `version`; without one, nothing
     * is sent and the sub-client is created without a consent record (non-fatal).
     *
     * @return array{terms_acknowledged?: true, terms_version?: string}
     */
    private function consentFields($api): array
    {
        try {
            $legalResp = $api->get('/api/v1/legal-version');
            $version   = $legalResp['ok'] ? trim((string) ($legalResp['data']['version'] ?? '')) : '';
        } catch (Throwable $e) {
            return [];
        }

        return $version === '' ? [] : ['terms_acknowledged' => true, 'terms_version' => $version];
    }

    public function suspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        if (($service->fields['use_module'] ?? 'true') === 'false') {
            return null;
        }

        $id = $this->getSubClientId($service);
        if (!$id) {
            $this->Input->setErrors(['service' => ['no_id' => 'No PanelDNS sub-client ID on this service.']]);
            return;
        }

        $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, ['status' => 'suspended']);

        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['suspend' => 'PanelDNS suspend failed. See module log for details.']]);
        }
    }

    public function unsuspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        if (($service->fields['use_module'] ?? 'true') === 'false') {
            return null;
        }

        $id = $this->getSubClientId($service);
        if (!$id) {
            $this->Input->setErrors(['service' => ['no_id' => 'No PanelDNS sub-client ID on this service.']]);
            return;
        }

        $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, ['status' => 'active']);

        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['unsuspend' => 'PanelDNS unsuspend failed. See module log for details.']]);
        }
    }

    /**
     * Cancel (terminate) a PanelDNS sub-client.
     *
     * GRACE-01: if the package specifies grace_period > 0, we suspend the
     * sub-client upstream and stamp the grace_period_deadline service field.
     * The paneldnsGraceExpiry cron task will perform the actual DELETE once
     * the deadline has passed. Returning null signals Blesta success.
     */
    public function cancelService($package, $service, $parent_package = null, $parent_service = null)
    {
        if (($service->fields['use_module'] ?? 'true') === 'false') {
            return null;
        }

        $id = $this->getSubClientId($service);
        if (!$id) {
            return null; // Nothing to delete — treat as success.
        }

        $graceDays = (int) ($package->meta->grace_period ?? 0);

        if ($graceDays > 0) {
            // GRACE-01: suspend upstream and store deadline; cron deletes later.
            $api = $this->makeApiFromRow($this->getModuleRow());
            $api->patchSubClient($id, ['status' => 'suspended']);

            $deadline = date('Y-m-d', strtotime("+{$graceDays} days"));

            // Store the deadline back into the service field.
            try {
                if (!isset($this->Services)) {
                    Loader::loadModels($this, ['Services']);
                }
                $this->Services->editField($service->id, [
                    'key'       => 'grace_period_deadline',
                    'value'     => $deadline,
                    'encrypted' => 0,
                ]);
            } catch (Throwable $e) {
                $this->log('cancelService.grace_deadline', $e->getMessage(), 'output', false);
            }

            return null;
        }

        // No grace period — delete immediately.
        $resp = $this->makeApiFromRow($this->getModuleRow())->deleteSubClient($id);

        if (!$resp['ok'] && $resp['status'] !== 404) {
            $this->Input->setErrors(['api' => ['delete' => 'PanelDNS termination failed. See module log for details.']]);
        }
    }

    /**
     * Change the zone/record limits on an existing sub-client.
     * Called by Blesta when the client upgrades or downgrades their plan.
     */
    public function changeServicePackage($package_from, $package_to, $service, $parent_package = null, $parent_service = null)
    {
        $id = $this->getSubClientId($service);
        if (!$id) {
            $this->Input->setErrors(['service' => ['no_id' => 'No PanelDNS sub-client ID on this service.']]);
            return;
        }

        $patch = [
            'zone_limit'  => (int) ($package_to->meta->zone_limit  ?? 0),
            'max_records' => (int) ($package_to->meta->max_records ?? 0),
        ];

        $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, $patch);

        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['change_package' => 'PanelDNS package change failed. See module log for details.']]);
        }
    }

    /**
     * BLESTA-LOAD-05: Blesta treats the return as pass/fail (the module template returns
     * `$this->Input->validates($vars)`, and errors are read from `$this->Input`). This
     * returned the error array, so a VALID order returned [] (falsy) and was refused.
     */
    public function validateService($package, array $vars = null): bool
    {
        $rules = [
            'sub_client_email' => [
                'format' => [
                    'rule'    => 'isEmail',
                    'message' => Language::_('paneldns.!error.sub_client_email.format', true),
                    'if_set'  => true,
                ],
            ],
        ];

        $this->Input->setRules($rules);
        return $this->Input->validates($vars);
    }

    // =========================================================================
    // Client area tab — full embedded DNS manager
    // =========================================================================

    public function getClientTabs($package): array
    {
        return [
            'tabClientUsage' => Language::_('paneldns.tab_client_usage', true),
        ];
    }

    /**
     * Renders the "DNS Manager" tab in the client area.
     *
     * Dispatches GET views and POST mutations for the full embedded DNS manager:
     * zone list, record editor, zone create/import/export, DNSSEC toggle.
     *
     * Dispatch order:
     *   1. Rate-limit check (60 req/min per sub_client_id, session-based).
     *   2. POST: verify CSRF; route to mutation handler; re-render appropriate view.
     *   3. GET: route to view renderer.
     *   4. Default: render overview.
     *
     * zone-export streams a text/plain file and calls exit — it never returns
     * to the Blesta template engine. All other actions return an HTML string.
     */
    public function tabClientUsage($package, $service, array $get = null, array $post = null, array $files = null): string
    {
        $id = $this->getSubClientId($service);

        if (!$id) {
            $this->view = $this->moduleView('tab_client_usage');
            $this->view->set('not_provisioned', true);
            return $this->view->fetch();
        }

        $row = $this->getModuleRow();
        $api = $this->makeApiFromRow($row);

        $serviceId = (int) ($service->id ?? 0);

        // RATE-01: check rate limit before any work.
        if ($this->rateLimit($id)) {
            // Fixed markup, nothing to escape (h() here printed the tags as text).
            return '<p class="alert alert-danger">Rate limit exceeded. Please wait before making more requests.</p>';
        }

        // FORM-FIELD-01 (3.2.3): every client-area form posts `pdns_action` (as the admin tab
        // posts `pdns_admin_action`). This read `paneldns_action`, so no form ever reached
        // its handler: every create, delete, import, record change and DNSSEC toggle just
        // re-rendered the page.
        $pdnsView   = $_GET['pdns']        ?? null;
        $pdnsAction = $_POST['pdns_action'] ?? null;

        // POST dispatch — all mutations.
        if ($pdnsAction !== null) {
            // CSRF-01: verify token on every POST.
            if (!$this->csrfVerify($serviceId)) {
                return '<p class="alert alert-danger">Security token mismatch. Please reload the page and try again.</p>';
            }

            return match ((string) $pdnsAction) {
                'do-zone-create'    => $this->doZoneCreate($api, $id, $serviceId),
                'do-zone-delete'    => $this->doZoneDelete($api, $id, $serviceId),
                'do-zone-import'    => $this->doZoneImport($api, $id, $serviceId),
                'do-record-create'  => $this->doRecordCreate($api, $id, $serviceId),
                'do-record-update'  => $this->doRecordUpdate($api, $id, $serviceId),
                'do-record-delete'  => $this->doRecordDelete($api, $id, $serviceId),
                'do-dnssec-toggle'  => $this->doDnssecToggle($api, $id, $serviceId),
                default             => $this->renderOverview($api, $id, $serviceId, $service, $package),
            };
        }

        // GET dispatch — views.
        return match ($pdnsView) {
            'zones'        => $this->renderZones($api, $id, $serviceId),
            'records'      => $this->renderRecords($api, $id, $serviceId),
            'zone-create'  => $this->renderZoneCreate($serviceId),
            'zone-import'  => $this->renderZoneImport($api, $id, $serviceId),
            'zone-export'  => $this->doZoneExport($api, $id),   // streams file + exits
            default        => $this->renderOverview($api, $id, $serviceId, $service, $package),
        };
    }

    // -------------------------------------------------------------------------
    // GET view renderers
    // -------------------------------------------------------------------------

    private function renderOverview($api, int $subClientId, int $serviceId, $service, $package): string
    {
        $data  = null;
        $error = null;

        try {
            $resp = $this->getSubClientSummary($api, $subClientId);
            if ($resp['ok']) {
                $data = $resp['data'];
            } else {
                $error = 'Unable to load usage data. Please try again later.';
            }
        } catch (Throwable $e) {
            $error = 'Unable to load usage data. Please try again later.';
        }

        // SSO button — non-fatal if it fails. Minted for the stored sub-client ID only
        // (SEC-SSO-02); no client-supplied identity is ever sent.
        $ssoUrl   = null;
        $ssoError = null;
        try {
            $ssoResp = $api->mintSsoToken($subClientId);
            if ($ssoResp['ok'] && !empty($ssoResp['data']['login_url'])
                && str_starts_with((string) $ssoResp['data']['login_url'], 'https://')) {
                $ssoUrl = $ssoResp['data']['login_url'];
            } elseif (PanelDnsApi::isSsoRefusedPlatformAdmin($ssoResp)) {
                // SEC-SSO-03: PanelDNS refused because the target is a platform admin.
                $ssoError = Language::_('paneldns.client_usage.sso_refused', true);
                $this->log('tabClientUsage.sso', 'SSO refused by PanelDNS (sso_refused_platform_admin) for sub-client ' . $subClientId, 'output', false);
            }
        } catch (Throwable $e) {
            // Non-fatal.
        }

        // NS card
        $nameservers = $this->fetchNameservers($api, $subClientId);

        // OVERVIEW-VARS-01 (3.2.3): the zone-health widget read $zone_health, which nothing
        // set. It now lists up to 5 zones whose status is not `active`, from the first page
        // of the sub-client's zones (ZoneApiResource `status`). Non-fatal.
        $zoneHealth = [];
        try {
            $zr = $api->get('/api/v1/zones', ['sub_client_id' => $subClientId]);
            if ($zr['ok'] && is_array($zr['data'] ?? null)) {
                foreach ($zr['data'] as $z) {
                    if (is_array($z) && (string) ($z['status'] ?? 'active') !== 'active') {
                        $zoneHealth[] = ['name' => (string) ($z['name'] ?? ''), 'status' => (string) ($z['status'] ?? '')];
                    }
                }
                $zoneHealth = array_slice($zoneHealth, 0, 5);
            }
        } catch (Throwable $e) {
            // Non-fatal — the widget simply does not render.
        }

        $this->view = $this->moduleView('tab_client_usage');
        $this->view->set('not_provisioned', false);
        // OVERVIEW-VARS-01: the view shows "Manage DNS Zones" only when $sub_client_id is set;
        // nothing set it, so every provisioned service said "Provisioning is pending".
        $this->view->set('sub_client_id', $subClientId);
        $this->view->set('zone_health', $zoneHealth);
        $this->view->set('data', $data);
        $this->view->set('sso_url', $ssoUrl);
        $this->view->set('sso_error', $ssoError);
        $this->view->set('error', $error);
        $this->view->set('nameservers', $nameservers);
        $this->view->set('service_id', $serviceId);
        $this->view->set('flash_messages', $this->flashMessages($serviceId));
        $this->view->set('csrf', $this->csrfToken($serviceId));
        return $this->view->fetch();
    }

    private function renderZones($api, int $subClientId, int $serviceId): string
    {
        $zones = [];
        $error = null;

        try {
            // PAGE-01: zones page at a fixed 50 (per_page is ignored); read every page.
            $resp = $api->getAllPages('/api/v1/zones', ['sub_client_id' => $subClientId]);
            if ($resp['ok']) {
                $zones = $resp['data'];
            } else {
                $error = 'Unable to load zones. Please try again later.';
            }
        } catch (Throwable $e) {
            $error = 'Unable to load zones. Please try again later.';
        }

        // OVERVIEW-VARS-01: the header read $zones_used / $zone_limit, which nothing set.
        // Used is the zones just listed; the limit is the summary's limits.zones (0 = the
        // org plan's, shown as a plain count). Non-fatal.
        $zoneLimit = 0;
        try {
            $sum = $this->getSubClientSummary($api, $subClientId);
            if ($sum['ok']) {
                $zoneLimit = (int) ($sum['data']['limits']['zones'] ?? 0);
            }
        } catch (Throwable $e) {
            // Non-fatal — the header shows the count without a limit.
        }

        $this->view = $this->moduleView('zones');
        $this->view->set('zones', $zones);
        $this->view->set('zones_used', count($zones));
        $this->view->set('zone_limit', $zoneLimit);
        $this->view->set('error', $error);
        $this->view->set('service_id', $serviceId);
        $this->view->set('flash_messages', $this->flashMessages($serviceId));
        $this->view->set('csrf', $this->csrfToken($serviceId));
        return $this->view->fetch();
    }

    private function renderRecords($api, int $subClientId, int $serviceId): string
    {
        $zoneId = (int) ($_GET['zone_id'] ?? 0);
        if ($zoneId <= 0) {
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        $zone = $this->fetchOwnZone($api, $subClientId, $zoneId);
        if (!$zone) {
            $this->flash($serviceId, 'error', 'Zone not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        $records = [];
        $error   = null;
        try {
            // PAGE-01: records honour per_page (1-500); read every page, not the first 200.
            $resp = $api->getAllPages("/api/v1/zones/{$zoneId}/records", ['per_page' => 500]);
            if ($resp['ok']) {
                $records = $resp['data'];
            } else {
                $error = 'Unable to load records. Please try again later.';
            }
        } catch (Throwable $e) {
            $error = 'Unable to load records. Please try again later.';
        }

        // DNSSEC-01: fetch DNSSEC status — non-fatal.
        $dnssec = null;
        try {
            $dnssec = $this->fetchDnssecStatus($api, $zoneId);
        } catch (Throwable $e) {
            // Non-fatal — template hides DNSSEC card if null.
        }

        $nameservers = $this->fetchNameservers($api, $subClientId);
        $editRecordId = (int) ($_GET['edit'] ?? 0) ?: null;

        $this->view = $this->moduleView('records');
        $this->view->set('zone', $zone);
        $this->view->set('records', $records);
        $this->view->set('error', $error);
        $this->view->set('service_id', $serviceId);
        $this->view->set('flash_messages', $this->flashMessages($serviceId));
        $this->view->set('csrf', $this->csrfToken($serviceId));
        $this->view->set('edit_record_id', $editRecordId);
        $this->view->set('nameservers', $nameservers);
        $this->view->set('dnssec', $dnssec);
        $this->view->set('allowed_types', self::ALLOWED_RECORD_TYPES);
        return $this->view->fetch();
    }

    private function renderZoneCreate(int $serviceId): string
    {
        $this->view = $this->moduleView('zone_create');
        $this->view->set('service_id', $serviceId);
        $this->view->set('csrf', $this->csrfToken($serviceId));
        $this->view->set('flash_messages', $this->flashMessages($serviceId));
        return $this->view->fetch();
    }

    private function renderZoneImport($api, int $subClientId, int $serviceId): string
    {
        $zones = [];
        try {
            // PAGE-01: every page, so a zone after the 50th can be picked.
            $resp  = $api->getAllPages('/api/v1/zones', ['sub_client_id' => $subClientId]);
            $zones = $resp['ok'] ? $resp['data'] : [];
        } catch (Throwable $e) {
            // Non-fatal — zone picker will be empty.
        }

        $this->view = $this->moduleView('zone_import');
        $this->view->set('zones', $zones);
        // The view preselects this zone (records page "Import" link); it was never set.
        $this->view->set('selected_zone_id', ((int) ($_GET['zone_id'] ?? 0)) ?: null);
        $this->view->set('service_id', $serviceId);
        $this->view->set('csrf', $this->csrfToken($serviceId));
        $this->view->set('flash_messages', $this->flashMessages($serviceId));
        return $this->view->fetch();
    }

    // -------------------------------------------------------------------------
    // POST mutation handlers
    // -------------------------------------------------------------------------

    /**
     * EXPORT-01: stream a BIND-format zone file to the browser and exit.
     *
     * Uses GET params (not POST) — called from the GET dispatch path.
     * Ownership-checked before streaming. On error, redirects with a flash.
     */
    private function doZoneExport($api, int $subClientId): string
    {
        $zoneId = (int) ($_GET['zone_id'] ?? 0);
        if ($zoneId <= 0) {
            $this->flash(0, 'error', 'Zone ID required.');
            // Cannot redirect cleanly — fall through to an inline error.
            return '<p class="alert alert-danger">Zone ID required.</p>';
        }

        // SEC-OWN: ownership check before exporting.
        $zone = $this->fetchOwnZone($api, $subClientId, $zoneId);
        if (!$zone) {
            return '<p class="alert alert-danger">Zone not found.</p>';
        }

        try {
            $resp = $api->get("/api/v1/zones/{$zoneId}/export");
        } catch (Throwable $e) {
            return '<p class="alert alert-danger">Export failed. Please try again later.</p>';
        }

        // Export endpoint returns text/plain; 'ok' may be false because it's not JSON.
        // Accept any 2xx status and use raw_body directly.
        $rawBody = (string) ($resp['raw_body'] ?? '');
        if (($resp['status'] ?? 0) < 200 || ($resp['status'] ?? 0) >= 300 || trim($rawBody) === '') {
            return '<p class="alert alert-danger">Export failed. The zone may not have a DNS provider configured yet.</p>';
        }

        $zoneName = preg_replace('/[^a-z0-9._-]/i', '_', (string) ($zone['name'] ?? 'zone'));
        $filename = $zoneName . '.zone';

        // Stream file — after this we exit, never returning to Blesta.
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($rawBody));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo $rawBody;
        exit;
    }

    private function doZoneCreate($api, int $subClientId, int $serviceId): string
    {
        // FORM-FIELD-01: zone_create.pdt's field is `zone_name`; this read `name`, so even a
        // dispatched create was refused as an empty name.
        $name = trim((string) ($_POST['zone_name'] ?? ''));

        $nameError = $this->validateZoneName($name);
        if ($nameError !== null) {
            $this->flash($serviceId, 'error', $nameError);
            return $this->renderZoneCreate($serviceId);
        }

        // QUOTA-01: pre-flight check against sub-client summary.
        try {
            $summary = $this->getSubClientSummary($api, $subClientId);
            if ($summary['ok']) {
                // QUOTA-KEYS-01: the summary is {usage: {zones}, limits: {zones}}. The keys
                // read before (zones_used, usage.active_zones, zone_limit, plan.zones) do not
                // exist, so the pre-flight never fired. limits.zones 0 = inherit the org
                // plan (no sub-client cap); PanelDNS enforces that one itself.
                $used  = (int) ($summary['data']['usage']['zones']  ?? 0);
                $limit = (int) ($summary['data']['limits']['zones'] ?? 0);
                if ($limit > 0 && $used >= $limit) {
                    $this->flash($serviceId, 'error',
                        "You've reached your zone limit ({$used}/{$limit}). Please contact support to upgrade.");
                    return $this->renderZoneCreate($serviceId);
                }
            }
        } catch (Throwable $e) {
            // Non-fatal — proceed without quota check if API is unreachable.
        }

        try {
            $resp = $api->post('/api/v1/zones', [
                'name'          => $name,
                'sub_client_id' => $subClientId,
            ]);
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Zone creation failed. Please try again later.');
            return $this->renderZoneCreate($serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Failed to create zone: ' . $this->apiError($resp));
            return $this->renderZoneCreate($serviceId);
        }

        $this->csrfRotate($serviceId);
        // SEC-M01: escape user-supplied name before embedding in flash.
        $this->flash($serviceId, 'success', 'Zone ' . htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ' created.');
        return $this->renderZones($api, $subClientId, $serviceId);
    }

    private function doZoneDelete($api, int $subClientId, int $serviceId): string
    {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        if ($zoneId <= 0 || !$this->fetchOwnZone($api, $subClientId, $zoneId)) {
            $this->flash($serviceId, 'error', 'Zone not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        try {
            $resp = $api->delete("/api/v1/zones/{$zoneId}");
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Delete failed. Please try again later.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Delete failed: ' . $this->apiError($resp));
        } elseif (!empty($resp['warning'])) {
            // DELETE-WARN-01: deleted in PanelDNS, but its DNS server refused; PanelDNS
            // retries nightly and says so in `warning`. Show it rather than "Zone deleted."
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'warning', 'Zone deleted in PanelDNS, with a warning: ' . (string) $resp['warning']);
        } else {
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'success', 'Zone deleted.');
        }
        return $this->renderZones($api, $subClientId, $serviceId);
    }

    private function doZoneImport($api, int $subClientId, int $serviceId): string
    {
        $zoneId   = (int) ($_POST['zone_id'] ?? 0);
        $bindText = (string) ($_POST['bind_text'] ?? '');

        if ($zoneId <= 0) {
            $this->flash($serviceId, 'error', 'Please select a zone.');
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        // SEC-H9: ownership check BEFORE size cap.
        if (!$this->fetchOwnZone($api, $subClientId, $zoneId)) {
            $this->flash($serviceId, 'error', 'Zone not found.');
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        if (trim($bindText) === '') {
            $this->flash($serviceId, 'error', 'Please paste BIND-format zone text.');
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        // SEC-M03 / IMPORT-API-01: PanelDNS accepts at most IMPORT_MAX_CHARS characters
        // (`zone_file` max:51200, which Laravel counts in characters). Refuse a longer file
        // here with a clear message instead of sending it for a 422.
        if (mb_strlen($bindText, 'UTF-8') > self::IMPORT_MAX_CHARS) {
            $this->flash($serviceId, 'error', 'Zone file too large (max 51,200 characters).');
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        try {
            // IMPORT-API-01: the field is `zone_file`. The module sent `bind`, which
            // PanelDNS does not read, so every import failed validation (422).
            $resp = $api->post("/api/v1/zones/{$zoneId}/import", ['zone_file' => $bindText]);
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Import failed. Please try again later.');
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Import failed: ' . $this->apiError($resp));
            return $this->renderZoneImport($api, $subClientId, $serviceId);
        }

        // IMPORT-API-01: the import answers `data: null` (no count), so the old
        // "Imported ? records" read a field that does not exist.
        $this->csrfRotate($serviceId);
        $this->flash($serviceId, 'success', 'Zone file imported.');

        // Redirect to the records view for that zone.
        $_GET['zone_id'] = $zoneId;
        return $this->renderRecords($api, $subClientId, $serviceId);
    }

    private function doRecordCreate($api, int $subClientId, int $serviceId): string
    {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        if ($zoneId <= 0 || !$this->fetchOwnZone($api, $subClientId, $zoneId)) {
            $this->flash($serviceId, 'error', 'Zone not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        $validationError = $this->validateRecord($_POST);
        if ($validationError !== null) {
            $this->flash($serviceId, 'error', $validationError);
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        $payload = $this->recordPayloadFromPost();

        try {
            $resp = $api->post("/api/v1/zones/{$zoneId}/records", $payload);
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Add record failed. Please try again later.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Add record failed: ' . $this->apiError($resp));
        } else {
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'success', 'Record added.');
        }

        $_GET['zone_id'] = $zoneId;
        return $this->renderRecords($api, $subClientId, $serviceId);
    }

    private function doRecordUpdate($api, int $subClientId, int $serviceId): string
    {
        $zoneId   = (int) ($_POST['zone_id']   ?? 0);
        $recordId = (int) ($_POST['record_id'] ?? 0);

        if ($zoneId <= 0 || !$this->fetchOwnZone($api, $subClientId, $zoneId) || $recordId <= 0) {
            $this->flash($serviceId, 'error', 'Record not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        // FIX-H3: verify the record actually belongs to this zone.
        try {
            $rec = $api->get("/api/v1/zones/{$zoneId}/records/{$recordId}");
            if (empty($rec['ok'])) {
                $this->flash($serviceId, 'error', 'Record not found.');
                $_GET['zone_id'] = $zoneId;
                return $this->renderRecords($api, $subClientId, $serviceId);
            }
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Record not found.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        $validationError = $this->validateRecord($_POST);
        if ($validationError !== null) {
            $this->flash($serviceId, 'error', $validationError);
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        $payload = $this->recordPayloadFromPost();

        try {
            $resp = $api->patch("/api/v1/zones/{$zoneId}/records/{$recordId}", $payload);
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Update failed. Please try again later.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Update failed: ' . $this->apiError($resp));
        } else {
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'success', 'Record updated.');
        }

        $_GET['zone_id'] = $zoneId;
        return $this->renderRecords($api, $subClientId, $serviceId);
    }

    private function doRecordDelete($api, int $subClientId, int $serviceId): string
    {
        $zoneId   = (int) ($_POST['zone_id']   ?? 0);
        $recordId = (int) ($_POST['record_id'] ?? 0);

        if ($zoneId <= 0 || !$this->fetchOwnZone($api, $subClientId, $zoneId) || $recordId <= 0) {
            $this->flash($serviceId, 'error', 'Record not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        // FIX-H3: verify the record belongs to this zone before deleting.
        try {
            $rec = $api->get("/api/v1/zones/{$zoneId}/records/{$recordId}");
            if (empty($rec['ok'])) {
                $this->flash($serviceId, 'error', 'Record not found.');
                $_GET['zone_id'] = $zoneId;
                return $this->renderRecords($api, $subClientId, $serviceId);
            }
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Record not found.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        try {
            $resp = $api->delete("/api/v1/zones/{$zoneId}/records/{$recordId}");
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'Delete failed. Please try again later.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error', 'Delete failed: ' . $this->apiError($resp));
        } else {
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'success', 'Record deleted.');
        }

        $_GET['zone_id'] = $zoneId;
        return $this->renderRecords($api, $subClientId, $serviceId);
    }

    /**
     * DNSSEC-01: enable or disable DNSSEC signing on a zone.
     *
     * POST pdns_action=do-dnssec-toggle with zone_id + enable (1|0).
     */
    private function doDnssecToggle($api, int $subClientId, int $serviceId): string
    {
        $zoneId = (int) ($_POST['zone_id'] ?? 0);
        if ($zoneId <= 0 || !$this->fetchOwnZone($api, $subClientId, $zoneId)) {
            $this->flash($serviceId, 'error', 'Zone not found.');
            return $this->renderZones($api, $subClientId, $serviceId);
        }

        $enable = isset($_POST['enable']) && (string) $_POST['enable'] === '1';

        try {
            $resp = $api->post("/api/v1/zones/{$zoneId}/dnssec", ['enable' => $enable]);
        } catch (Throwable $e) {
            $this->flash($serviceId, 'error', 'DNSSEC toggle failed. Please try again later.');
            $_GET['zone_id'] = $zoneId;
            return $this->renderRecords($api, $subClientId, $serviceId);
        }

        if (!$resp['ok']) {
            $this->flash($serviceId, 'error',
                'DNSSEC ' . ($enable ? 'enable' : 'disable') . ' failed: ' . $this->apiError($resp));
        } else {
            $this->csrfRotate($serviceId);
            $this->flash($serviceId, 'success', $enable
                ? 'DNSSEC enabled. Add the DS records below to your domain registrar to complete setup.'
                : 'DNSSEC disabled.');
        }

        $_GET['zone_id'] = $zoneId;
        return $this->renderRecords($api, $subClientId, $serviceId);
    }

    // =========================================================================
    // Admin area tab — sub-client detail + zone list + resync + resend welcome
    // =========================================================================

    public function getAdminTabs($package): array
    {
        return [
            'tabAdminActions' => Language::_('paneldns.tab_admin_actions', true),
        ];
    }

    /**
     * Renders the admin service detail tab.
     *
     * Shows sub-client summary, the first page of zones (50), and action buttons:
     * - Resync: reload the summary data.
     * - Resend Welcome Email: mint a fresh SSO token and resend.
     * - Link existing sub-client (unlinked services only): see linkExistingSubClient().
     */
    public function tabAdminActions($package, $service, array $get = null, array $post = null, array $files = null): string
    {
        $this->view = $this->moduleView('tab_admin_actions');

        $id          = $this->getSubClientId($service);
        $linkError   = null;
        $linkSuccess = null;

        // SEC-LINK-03: explicit, per-service admin action. Only offered while the
        // service has no stored sub-client ID, so it can never re-point a linked one.
        if (!$id && (($post['pdns_admin_action'] ?? '') === 'link_existing')) {
            $link = $this->linkExistingSubClient($service, (array) $post);
            if ($link['error'] !== null) {
                $linkError = $link['error'];
            } else {
                $id          = $link['id'];
                $linkSuccess = $link['email'];
            }
        }

        if (!$id) {
            $this->view->set('not_provisioned', true);
            $this->view->set('data', null);
            $this->view->set('error', null);
            $this->view->set('sync_success', false);
            $this->view->set('resend_success', false);
            $this->view->set('resend_error', null);
            $this->view->set('link_error', $linkError);
            $this->view->set('link_success', null);
            $this->view->set('sub_client_id', null);
            $this->view->set('admin_url', null);
            $this->view->set('zones', []);
            return $this->view->fetch();
        }

        $row         = $this->getModuleRow();
        $api         = $this->makeApiFromRow($row);
        $data        = null;
        $error       = null;
        $syncSuccess = false;
        $resendSuccess = false;
        $resendError   = null;

        // Handle POST actions.
        $adminAction = $post['pdns_admin_action'] ?? '';
        if ($adminAction === 'resync' || $adminAction === 'sync') {
            $syncSuccess = true; // Flag — data is always freshly fetched below.
        }

        if ($adminAction === 'resend_welcome') {
            $email = $this->getServiceField($service, 'sub_client_email') ?? '';
            $name  = ''; // Name not stored in service fields; use email as fallback.
            try {
                $result = $this->sendWelcomeEmail($api, $id, $email, $name, $package, $row, '');
                if ($result) {
                    $resendSuccess = true;
                } else {
                    $resendError = 'Welcome email could not be sent. Check the module log.';
                }
            } catch (Throwable $e) {
                $resendError = 'Welcome email failed: ' . substr($e->getMessage(), 0, 256);
            }
        }

        // Always fetch fresh data.
        try {
            $resp = $this->getSubClientSummary($api, $id);
            if ($resp['ok']) {
                $data = $resp['data'];
            } else {
                $error = Language::_('paneldns.admin_actions.error', true);
            }
        } catch (Throwable $e) {
            $error = Language::_('paneldns.admin_actions.error', true);
        }

        // ADMIN-PAGE-01: the first page of zones. /api/v1/zones pages at a fixed 50 and
        // ignores per_page; the module sent per_page=20 and the tab said "first 20". The
        // total comes from meta.total, so the tab can say how many it is not showing.
        $zones      = [];
        $zonesTotal = null;
        try {
            $zonesResp = $api->get('/api/v1/zones', ['sub_client_id' => $id]);
            if ($zonesResp['ok'] && is_array($zonesResp['data'] ?? null)) {
                $zones      = array_values(array_filter($zonesResp['data'], 'is_array'));
                $zonesTotal = isset($zonesResp['meta']['total']) ? (int) $zonesResp['meta']['total'] : null;
            }
        } catch (Throwable $e) {
            // Non-fatal — zones list is informational.
        }

        $baseUrl  = rtrim($row->meta->base_url ?? '', '/');
        // SEC-SSO-01: validate base_url starts with https:// before constructing admin URL.
        $adminUrl = ($baseUrl && str_starts_with($baseUrl, 'https://'))
            ? $baseUrl . '/admin/sub-clients/' . $id
            : null;

        $this->view->set('not_provisioned', false);
        $this->view->set('sub_client_id', $id);
        $this->view->set('data', $data);
        $this->view->set('error', $error);
        $this->view->set('sync_success', $syncSuccess);
        $this->view->set('resend_success', $resendSuccess);
        $this->view->set('resend_error', $resendError);
        $this->view->set('link_error', null);
        $this->view->set('link_success', $linkSuccess);
        $this->view->set('admin_url', $adminUrl);
        $this->view->set('zones', $zones);
        $this->view->set('zones_total', $zonesTotal);
        // DRIFT-404-01: the date drift sync last could not find the sub-client, or ''.
        $this->view->set('drift_not_found', (string) $this->getServiceField($service, self::NOT_FOUND_FIELD));
        return $this->view->fetch();
    }

    /**
     * BLESTA-LOAD-06: Blesta renders the return value as HTML (the module template returns
     * `$this->view->fetch()`), so these returned an array that never displayed. They now
     * render service_info.pdt, which escapes every label and value itself — values are
     * passed raw here so nothing is escaped twice.
     */
    public function getClientServiceInfo($service, $package): string
    {
        $email = $this->getServiceField($service, 'sub_client_email') ?: '—';
        $id    = $this->getSubClientId($service);

        return $this->renderServiceInfo([
            Language::_('paneldns.service_fields.sub_client_email', true) => (string) $email,
            'Sub-client ID' => $id ? (string) $id : '—',
        ]);
    }

    public function getAdminServiceInfo($service, $package): string
    {
        $email    = $this->getServiceField($service, 'sub_client_email') ?: '—';
        $id       = $this->getSubClientId($service);
        $zl       = (string) ($package->meta->zone_limit  ?? '0');
        $mr       = (string) ($package->meta->max_records ?? '0');
        $deadline = $this->getServiceField($service, 'grace_period_deadline') ?: '—';

        return $this->renderServiceInfo([
            Language::_('paneldns.service_fields.sub_client_email', true) => (string) $email,
            'Sub-client ID'         => $id ? (string) $id : '—',
            'Zone limit'            => $zl === '0' ? '∞' : $zl,
            'Record limit'          => $mr === '0' ? '∞' : $mr,
            'Grace period deadline' => (string) $deadline,
        ]);
    }

    /** @param array<string,string> $rows label => value, unescaped (the view escapes) */
    private function renderServiceInfo(array $rows): string
    {
        $this->moduleView('service_info');
        $this->view->set('service_info', $rows);

        return $this->view->fetch();
    }

    // =========================================================================
    // Welcome email
    // =========================================================================

    /**
     * Mint a 60-second SSO token and send a welcome email to the sub-client.
     *
     * Uses Blesta's Emails model if available, falls back to @mail().
     * Non-fatal: errors are caught and logged.
     *
     * @param PanelDnsApi $api
     * @param int $subClientId
     * @param string $email Recipient email address.
     * @param string $name Recipient display name.
     * @param object $package Blesta package (for NS overrides, soa_email).
     * @param object $row Module row (for NS fallbacks, base_url).
     * @param string $storedNs Comma-separated NS from service notes (may be empty).
     * @return bool True on success.
     */
    private function sendWelcomeEmail($api, int $subClientId, string $email, string $name, $package, $row, string $storedNs): bool
    {
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Mint a 60-second SSO login URL.
        $loginUrl    = null;
        $loginExpiry = '60 seconds';
        try {
            $ssoResp = $api->mintSsoToken($subClientId);
            if ($ssoResp['ok'] && !empty($ssoResp['data']['login_url'])
                && str_starts_with((string) $ssoResp['data']['login_url'], 'https://')) {
                $loginUrl = $ssoResp['data']['login_url'];
                if (!empty($ssoResp['data']['expires_in'])) {
                    $secs        = (int) $ssoResp['data']['expires_in'];
                    $loginExpiry = $secs >= 60 ? floor($secs / 60) . ' minute(s)' : $secs . ' second(s)';
                }
            } elseif (PanelDnsApi::isSsoRefusedPlatformAdmin($ssoResp)) {
                // SEC-SSO-03: no login link; the email falls back to the plain portal URL.
                $this->log('sendWelcomeEmail.sso', 'SSO refused by PanelDNS (sso_refused_platform_admin) for sub-client ' . $subClientId, 'output', false);
            }
        } catch (Throwable $e) {
            // Non-fatal — proceed with portal URL if SSO is unavailable.
        }

        // Nameservers — prefer package meta overrides, then stored NS, then org API.
        $nameservers = [];
        foreach ([1, 2, 3, 4] as $n) {
            $key = "ns{$n}_hostname";
            $ns  = trim((string) ($package->meta->$key ?? $row->meta->$key ?? ''));
            if ($ns !== '') $nameservers[] = $ns;
        }
        if (empty($nameservers) && $storedNs !== '') {
            $nameservers = array_filter(array_map('trim', explode(',', $storedNs)));
        }
        if (empty($nameservers)) {
            try {
                // NS-EFFECTIVE-01: `effective`, else `nameservers` on an older server.
                $nameservers = $api->orgNameservers();
            } catch (Throwable $e) { /* Non-fatal */ }
        }

        $soaEmail  = trim((string) ($package->meta->soa_email ?? $row->meta->soa_email ?? ''));
        $baseUrl   = rtrim((string) ($row->meta->base_url ?? ''), '/');
        $portalUrl = str_starts_with($baseUrl, 'https://') ? $baseUrl : '';

        $nsHtml = '';
        if (!empty($nameservers)) {
            $nsHtml = '<ul>';
            foreach ($nameservers as $ns) {
                $nsHtml .= '<li>' . htmlspecialchars((string) $ns, ENT_QUOTES, 'UTF-8') . '</li>';
            }
            $nsHtml .= '</ul>';
        }

        $displayName  = $name ?: $email;
        $safeEmail    = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
        $safeName     = htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8');
        $safeSoa      = htmlspecialchars($soaEmail, ENT_QUOTES, 'UTF-8');
        $safePortal   = $portalUrl ? htmlspecialchars($portalUrl, ENT_QUOTES, 'UTF-8') : '';
        $safeLoginUrl = $loginUrl ? htmlspecialchars($loginUrl, ENT_QUOTES, 'UTF-8') : '';
        $safeExpiry   = htmlspecialchars($loginExpiry, ENT_QUOTES, 'UTF-8');

        $subject = 'Your PanelDNS Account is Ready';
        $body    = <<<HTML
        <p>Hello {$safeName},</p>
        <p>Your PanelDNS DNS hosting account has been set up and is ready to use.</p>
        HTML;

        if ($safeLoginUrl !== '') {
            $body .= <<<HTML
            <p><strong><a href="{$safeLoginUrl}">Click here to log in to your DNS portal</a></strong>
            (this link expires in {$safeExpiry}).</p>
            HTML;
        } elseif ($safePortal !== '') {
            $body .= <<<HTML
            <p><strong><a href="{$safePortal}">Log in to your DNS portal</a></strong></p>
            HTML;
        }

        if (!empty($nameservers)) {
            $body .= '<p><strong>Your nameservers are:</strong>' . $nsHtml . '</p>';
            $body .= '<p>Point your domain\'s nameservers to the above to use PanelDNS.</p>';
        }

        if ($safeSoa !== '') {
            $body .= "<p>SOA contact email: {$safeSoa}</p>";
        }

        $body .= '<p>Thank you for choosing PanelDNS.</p>';

        // Attempt to use Blesta's Emails model.
        try {
            if (class_exists('Loader')) {
                Loader::loadModels($this, ['Emails']);
            }
            if (isset($this->Emails)) {
                $this->Emails->send(
                    'paneldns_welcome',
                    null,
                    null,
                    $email,
                    $displayName,
                    null,
                    null,
                    [
                        'login_url'    => $loginUrl ?? '',
                        'login_expires' => $loginExpiry,
                        'portal_url'   => $portalUrl,
                        'nameservers'  => implode(', ', $nameservers),
                        'soa_email'    => $soaEmail,
                    ]
                );
                return true;
            }
        } catch (Throwable $e) {
            // Fall through to @mail().
        }

        // Fallback: basic @mail().
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= "Content-type: text/html; charset=utf-8\r\n";
        $headers .= 'From: noreply@' . (parse_url($baseUrl, PHP_URL_HOST) ?: 'paneldns.com') . "\r\n";

        // SEC: guard against header injection in the recipient address.
        if (preg_match('/[\r\n\0]/', $email)) {
            return false;
        }

        $sent = @mail($email, $subject, $body, $headers);

        try {
            $this->log(
                'sendWelcomeEmail',
                json_encode(['sub_client_id' => $subClientId, 'to' => $email, 'method' => 'mail', 'result' => $sent]),
                'output',
                $sent
            );
        } catch (Throwable $e) { /* Swallow */ }

        return (bool) $sent;
    }

    // =========================================================================
    // Cron tasks — drift sync + grace-period expiry
    // =========================================================================

    public function getCronTasks(): array
    {
        return [
            [
                'key'         => 'paneldns_drift_sync',
                'task_type'   => 'module',
                'dir'         => 'paneldns',
                'name'        => 'PanelDNS Drift Sync',
                'description' => 'Reconciles Blesta service status with upstream PanelDNS sub-client status. Runs daily at 08:00.',
                'type'        => 'time',
                'type_value'  => '08:00',
                'run_id'      => 'paneldns',
                'task_id'     => 'paneldns_drift_sync',
            ],
            [
                'key'         => 'paneldns_grace_expiry',
                'task_type'   => 'module',
                'dir'         => 'paneldns',
                'name'        => 'PanelDNS Grace Period Expiry',
                'description' => 'Permanently deletes sub-clients whose grace period has expired. Runs daily at 09:00.',
                'type'        => 'time',
                'type_value'  => '09:00',
                'run_id'      => 'paneldns',
                'task_id'     => 'paneldns_grace_expiry',
            ],
        ];
    }

    /**
     * DRIFT-404-01: a server whose sub-client lookups include at least this many 404s, and
     * more 404s than other answers, is treated as a token/org mistake, not as deleted
     * sub-clients. Same threshold as paneldns-whmcs and paneldns-reseller-whmcs.
     */
    public const MASS_NOT_FOUND_MIN = 3;

    /** DRIFT-404-01: service field set (to the date) on a service whose sub-client was not found. */
    public const NOT_FOUND_FIELD = 'drift_not_found';

    /**
     * Drift sync cron task.
     *
     * Iterates all active/suspended PanelDNS services, fetches their upstream
     * sub-client status, and stamps Blesta services accordingly.
     * Capped at 100 services per run to avoid PHP timeouts.
     *
     * DRIFT-404-01 (3.2.3), as the WHMCS modules: a 404 never cancels the Blesta service.
     * Up to 3.2.2 every 404 set the service `canceled`, so a wrong API token (another org's
     * token on the server row) cancelled every service on that server in one run. Now a 404
     * is logged and the service gets the `drift_not_found` field (shown on the admin tab);
     * when 404s are most of a server's answers (MASS_NOT_FOUND_MIN), or the server answers
     * 401/403, that server's services are left alone for the run and one log line names it.
     * A 429 stops the run; the next one carries on.
     *
     * DRIFT-TRUTH-01 (3.2.3), as the WHMCS modules: Blesta is the source of truth for a
     * service's status. Drift sync only tightens (decideDrift()): a service Blesta has
     * active whose sub-client is suspended in PanelDNS is suspended in Blesta; a service
     * Blesta has suspended whose sub-client is active in PanelDNS is suspended again in
     * PanelDNS (Blesta untouched); anything else that differs (pending, in review, …) is
     * logged as "drift reported, not applied". Up to 3.2.2 the second case set the Blesta
     * service active, so a suspension for non-payment or abuse was lifted the night after
     * anyone re-activated the sub-client in PanelDNS.
     */
    public function paneldnsDriftSync(array $run_settings): void
    {
        Loader::loadModels($this, ['Services']);

        $processed  = 0;
        $driftFixed = 0;
        $errors     = 0;
        $flagged    = 0;
        $reported   = 0;
        $limit      = 100;
        $notes      = [];

        $moduleRows = $this->allModuleRows();
        if (empty($moduleRows)) {
            return;
        }

        foreach ($moduleRows as $row) {
            if ($processed >= $limit) break;

            $rowId    = (int) ($row->id ?? 0);
            $answered = 0;
            $notFound = [];
            $stopped  = null; // 'auth' | 'not_found' | 'rate_limited'

            try {
                $api      = $this->makeApiFromRow($row);
                $services = $this->getServicesForRow($row);

                foreach ($services as $svc) {
                    if ($processed >= $limit) break;

                    // As the WHMCS modules skip Terminated/Cancelled: a canceled service is
                    // done (or waiting out its grace period, sub-client suspended upstream).
                    if ((string) ($svc->status ?? '') === 'canceled') {
                        continue;
                    }

                    $subClientId = $this->getServiceField($svc, 'sub_client_id');
                    if (!$subClientId || !is_numeric($subClientId)) {
                        $processed++;
                        continue;
                    }

                    try {
                        $resp   = $api->getSubClient((int) $subClientId);
                        $status = (int) ($resp['status'] ?? 0);

                        if (!$resp['ok'] && $status === 429) {
                            $stopped = 'rate_limited';
                            break;
                        }
                        if (!$resp['ok'] && in_array($status, [401, 403], true)) {
                            // A refused token refuses every lookup: stop calling this server.
                            $stopped = 'auth';
                            break;
                        }
                        if (!$resp['ok'] && $status === 404) {
                            // DRIFT-404-01: never cancel; flagged below once the run shows
                            // the 404s are the exception on this server.
                            $answered++;
                            $notFound[] = [$svc, (int) $subClientId];
                            if (count($notFound) >= self::MASS_NOT_FOUND_MIN && count($notFound) === $answered) {
                                $processed++;
                                $stopped = 'not_found';
                                break;
                            }
                        } elseif ($resp['ok']) {
                            $answered++;
                            $upstreamStatus = (string) ($resp['data']['status'] ?? 'unknown');
                            $blestaStatus   = (string) ($svc->status ?? '');

                            // DRIFT-TRUTH-01: Blesta is the source of truth; only tighten.
                            $action = self::decideDrift($blestaStatus, $upstreamStatus);
                            if ($action === 'upstream:suspend') {
                                // Blesta suspended the service; the sub-client must not stay usable.
                                $patch = $api->patchSubClient((int) $subClientId, ['status' => 'suspended']);
                                if ($patch['ok'] ?? false) {
                                    $driftFixed++;
                                    $notes[] = "service #" . (int) $svc->id . ": sub-client {$subClientId} was active in PanelDNS"
                                        . ' while Blesta has the service suspended; suspended it again in PanelDNS.';
                                } elseif ((int) ($patch['status'] ?? 0) === 429) {
                                    $stopped = 'rate_limited';
                                    $processed++;
                                    break;
                                } else {
                                    $errors++;
                                }
                            } elseif ($action !== null && str_starts_with($action, 'blesta:')) {
                                $this->updateServiceStatus($svc->id, substr($action, 7));
                                $driftFixed++;
                            } elseif ($action !== null) {
                                $notes[] = 'drift reported, not applied: service #' . (int) $svc->id . ' is "'
                                    . preg_replace('/[^a-z_]/', '', $blestaStatus) . '" in Blesta, sub-client ' . $subClientId
                                    . ' is "' . preg_replace('/[^a-z_]/', '', $upstreamStatus) . '" in PanelDNS.'
                                    . ' Blesta is the source of truth; change whichever is wrong.';
                                $reported++;
                            }

                            // Found again (e.g. the ID was corrected): clear an old flag.
                            if ((string) $this->getServiceField($svc, self::NOT_FOUND_FIELD) !== '') {
                                $this->storeServiceField($svc, self::NOT_FOUND_FIELD, '');
                            }
                        } else {
                            $errors++; // transient; the next run retries
                        }
                    } catch (Throwable $e) {
                        $errors++;
                    }

                    $processed++;
                }
            } catch (Throwable $e) {
                $errors++;
            }

            if ($stopped === 'auth') {
                $notes[] = "server row #{$rowId}: PanelDNS refused the API token (HTTP 401/403); no service was changed."
                    . " Check the server's API token.";
                continue;
            }

            if ($notFound !== []) {
                if (self::looksLikeWrongOrg(count($notFound), $answered, $stopped === 'not_found')) {
                    $notes[] = 'server row #' . $rowId . ': ' . count($notFound) . " of {$answered} sub-clients looked up"
                        . ' were not found in PanelDNS. No service was changed or flagged: check that the'
                        . " server's API token belongs to the right PanelDNS organisation.";
                } else {
                    foreach ($notFound as [$svc, $scId]) {
                        $notes[] = "sub-client {$scId} of service #" . (int) $svc->id . ' was not found in PanelDNS (HTTP 404).'
                            . ' The service was not changed. If the sub-client was deleted in PanelDNS on purpose,'
                            . ' cancel the service in Blesta; otherwise check its sub-client ID.';
                        if ((string) $this->getServiceField($svc, self::NOT_FOUND_FIELD) === ''
                            && $this->storeServiceField($svc, self::NOT_FOUND_FIELD, date('Y-m-d'))) {
                            $flagged++;
                        }
                    }
                }
            }

            if ($stopped === 'rate_limited') {
                $notes[] = 'drift sync stopped early: PanelDNS rate limit (HTTP 429); the next run carries on.';
                break;
            }
        }

        $this->log(
            'paneldns_drift_sync',
            serialize(['processed' => $processed, 'drift_fixed' => $driftFixed, 'flagged' => $flagged, 'reported' => $reported,
                       'errors' => $errors, 'notes' => $notes]),
            'output',
            true
        );
    }

    /**
     * DRIFT-404-01: are these 404s a token/org mistake rather than deleted sub-clients?
     * Same rule as the WHMCS modules' DriftSync::looksLikeWrongOrg().
     */
    /** DRIFT-TRUTH-01: the Blesta statuses drift sync may write, least to most restrictive. */
    public const STATUS_RANK = ['active' => 0, 'suspended' => 1];

    /**
     * DRIFT-TRUTH-01: what to do for a Blesta status and an upstream sub-client status. The
     * same decisions as the WHMCS modules' DriftSync::decide():
     *
     *   'upstream:suspend'   Blesta suspended, PanelDNS active: suspend the sub-client again
     *   'blesta:suspended'   the upstream status is stricter than Blesta's: write it
     *   'report:<status>'    it differs but is not stricter: log, never apply
     *   null                 in step, or an unknown upstream status
     *
     * A sub-client is `active` or `suspended` (SubClientController); a deleted one is a 404,
     * handled by DRIFT-404-01. Never returns an action that leaves a service less
     * restricted than Blesta has it.
     */
    public static function decideDrift(string $blestaStatus, string $remoteStatus): ?string
    {
        if (!in_array($remoteStatus, ['active', 'suspended'], true) || $blestaStatus === $remoteStatus) {
            return null;
        }
        if ($blestaStatus === 'suspended' && $remoteStatus === 'active') {
            return 'upstream:suspend';
        }
        $stricter = isset(self::STATUS_RANK[$blestaStatus])
            && self::STATUS_RANK[$remoteStatus] > self::STATUS_RANK[$blestaStatus];
        return ($stricter ? 'blesta:' : 'report:') . $remoteStatus;
    }

    public static function looksLikeWrongOrg(int $notFound, int $answered, bool $stoppedEarly): bool
    {
        if ($stoppedEarly) return true;
        return $notFound >= self::MASS_NOT_FOUND_MIN && $notFound * 2 > $answered;
    }

    /**
     * Grace-period expiry cron task. Runs daily at 09:00.
     *
     * Scans all Cancelled PanelDNS services that have a non-empty
     * grace_period_deadline. For each where deadline <= today:
     *   1. Calls DELETE /api/v1/sub-clients/{id}.
     *   2. Clears the grace_period_deadline service field.
     *   3. Logs the result.
     *
     * Capped at 100 services per run.
     */
    public function paneldnsGraceExpiry(array $run_settings): void
    {
        Loader::loadModels($this, ['Services']);

        $processed = 0;
        $deleted   = 0;
        $errors    = 0;
        $limit     = 100;
        $today     = date('Y-m-d');

        $moduleRows = $this->allModuleRows();
        if (empty($moduleRows)) {
            return;
        }

        foreach ($moduleRows as $row) {
            if ($processed >= $limit) break;

            try {
                $api = $this->makeApiFromRow($row);

                // Fetch cancelled services for this module row.
                $services = [];
                try {
                    $results = $this->Services->getList(null, 'canceled', 1, null, ['module_row_id' => $row->id ?? 0]);
                    $services = is_array($results) ? $results : [];
                } catch (Throwable $e) {
                    $errors++;
                    continue;
                }

                foreach ($services as $svc) {
                    if ($processed >= $limit) break;

                    $subClientId = (int) ($this->getServiceField($svc, 'sub_client_id') ?? 0);
                    $deadline    = (string) ($this->getServiceField($svc, 'grace_period_deadline') ?? '');

                    if (!$subClientId || empty($deadline)) {
                        $processed++;
                        continue;
                    }

                    // GRACE-01: only process if deadline <= today.
                    if ($deadline > $today) {
                        $processed++;
                        continue;
                    }

                    try {
                        $resp = $api->deleteSubClient($subClientId);

                        if ($resp['ok'] || $resp['status'] === 404) {
                            // Clear the deadline field so we don't retry.
                            try {
                                $this->Services->editField($svc->id, [
                                    'key'       => 'grace_period_deadline',
                                    'value'     => '',
                                    'encrypted' => 0,
                                ]);
                            } catch (Throwable $e) { /* Best effort */ }

                            $deleted++;
                        } else {
                            $errors++;
                        }
                    } catch (Throwable $e) {
                        $errors++;
                    }

                    $processed++;
                }
            } catch (Throwable $e) {
                $errors++;
            }
        }

        $this->log(
            'paneldns_grace_expiry',
            serialize(['processed' => $processed, 'deleted' => $deleted, 'errors' => $errors, 'date' => $today]),
            'output',
            true
        );
    }

    // =========================================================================
    // Security helpers
    // =========================================================================

    /**
     * CSRF-01: generate or return an existing per-service CSRF token.
     *
     * Token is stored in $_SESSION['paneldns_csrf_{serviceId}'].
     * Service-scoped: a token from one product cannot mutate another.
     */
    private function csrfToken(int $serviceId): string
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $key = 'paneldns_csrf_' . $serviceId;
        if (empty($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(24));
        }
        return $_SESSION[$key];
    }

    /**
     * CSRF-01: verify POST token matches session token via constant-time comparison.
     *
     * POST field name: pdns_token.
     * Returns true if valid, false if mismatched or missing.
     */
    private function csrfVerify(int $serviceId): bool
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $key      = 'paneldns_csrf_' . $serviceId;
        $expected = $_SESSION[$key] ?? '';
        $supplied = (string) ($_POST['csrf'] ?? '');
        if ($expected === '' || !hash_equals($expected, $supplied)) {
            return false;
        }
        return true;
    }

    /**
     * CSRF-01: rotate the token after each successful mutation (prevents replay).
     */
    private function csrfRotate(int $serviceId): void
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['paneldns_csrf_' . $serviceId] = bin2hex(random_bytes(24));
    }

    /**
     * RATE-01: session-based sliding window rate limit — 60 requests/60s per sub-client.
     *
     * Returns true if the limit is exceeded (caller should abort the request).
     * Per-process only (not shared across workers — sufficient for client-area usage).
     */
    private function rateLimit(int $subClientId): bool
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }

        $rlKey  = 'paneldns_rl_'    . $subClientId;
        $tsKey  = 'paneldns_rl_ts_' . $subClientId;
        $now    = time();
        $window = 60;
        $max    = 60;

        $hits      = (int)  ($_SESSION[$rlKey]  ?? 0);
        $windowStart = (int)($_SESSION[$tsKey] ?? 0);

        if ($now - $windowStart >= $window) {
            // Reset window.
            $_SESSION[$rlKey]  = 1;
            $_SESSION[$tsKey] = $now;
            return false;
        }

        if ($hits >= $max) {
            return true; // Exceeded.
        }

        $_SESSION[$rlKey] = $hits + 1;
        return false;
    }

    // =========================================================================
    // Flash message helpers
    // =========================================================================

    /**
     * Store a flash message for the next page render.
     *
     * @param int    $serviceId Scoped to service so multiple tabs don't bleed.
     * @param string $type      'success' or 'error'
     * @param string $message   Capped at 512 chars.
     */
    private function flash(int $serviceId, string $type, string $message): void
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['paneldns_flash_' . $serviceId] = [
            'type' => $type,
            'msg'  => substr((string) $message, 0, 512),
        ];
    }

    /**
     * Retrieve and clear flash messages for the given service.
     *
     * @return array{type: string, msg: string}|null
     */
    /**
     * FLASH-VIEW-01: the views read `$flash_messages`, a list of {type, msg}; the module
     * set `flash`, a single message, so no flash (errors included) ever showed.
     *
     * @return list<array{type: string, msg: string}>
     */
    private function flashMessages(int $serviceId): array
    {
        $f = $this->getFlash($serviceId);
        return is_array($f) ? [$f] : [];
    }

    private function getFlash(int $serviceId): ?array
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $key = 'paneldns_flash_' . $serviceId;
        $f   = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $f;
    }

    /**
     * Extract and cap an API error string (256 chars) before passing to flash.
     * Prevents raw stack traces or large JSON error bodies leaking to the client.
     */
    private function apiError(array $resp, string $fallback = 'Unknown error.'): string
    {
        return substr((string) ($resp['error'] ?? $resp['message'] ?? $fallback), 0, 256);
    }

    // =========================================================================
    // Validation helpers
    // =========================================================================

    /**
     * Zone name validation.
     *
     * @return string|null Error message, or null if valid.
     */
    private function validateZoneName(string $name): ?string
    {
        if ($name === '') {
            return 'Zone name is required.';
        }
        if (strlen($name) > 253) {
            return 'Zone name must be 253 characters or fewer.';
        }
        if (str_contains($name, '..')) {
            return 'Zone name must not contain consecutive dots.';
        }
        if (!preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9_\-]|\.[a-zA-Z0-9])*$/', $name)) {
            return 'Zone name contains invalid characters.';
        }
        return null;
    }

    /**
     * Record field validation.
     *
     * @param array $data POST data (type, name, content, ttl).
     * @return string|null Error message, or null if valid.
     */
    private function validateRecord(array $data): ?string
    {
        $type    = strtoupper(trim((string) ($data['type']    ?? 'A')));
        $name    = trim((string) ($data['name']    ?? '@'));
        $content = trim((string) ($data['content'] ?? ''));
        $ttl     = (int) ($data['ttl'] ?? 3600);

        // SEC-M02: allowlist record type.
        if (!in_array($type, self::ALLOWED_RECORD_TYPES, true)) {
            return 'Invalid record type: ' . htmlspecialchars($type, ENT_QUOTES, 'UTF-8') . '.';
        }
        // Name: ≤253 chars, no control characters.
        if (strlen($name) > 253) {
            return 'Record name is too long (max 253 characters).';
        }
        if (preg_match('/[\x00-\x1F\x7F]/', $name)) {
            return 'Record name contains invalid characters.';
        }
        // Content: ≤4096 chars, no null bytes or bare CR/LF (injection risk in zone files).
        if (strlen($content) > 4096) {
            return 'Record content is too long (max 4096 characters).';
        }
        if (preg_match('/[\x00\r\n]/', $content)) {
            return 'Record content contains invalid characters.';
        }
        // TTL: minimum 60 seconds server-side (L15).
        if ($ttl < 60) {
            return 'TTL must be at least 60 seconds.';
        }
        return null;
    }

    /**
     * Build a clean record payload from POST data after validation has passed.
     */
    private function recordPayloadFromPost(): array
    {
        $type     = strtoupper(trim((string) ($_POST['type']    ?? 'A')));
        $name     = trim((string) ($_POST['name']    ?? '@'));
        $content  = trim((string) ($_POST['content'] ?? ''));
        $ttl      = max(60, (int) ($_POST['ttl'] ?? 3600));
        $priority = isset($_POST['priority']) && $_POST['priority'] !== ''
            ? (int) $_POST['priority']
            : null;

        $payload = [
            'name'    => $name,
            'type'    => $type,
            'content' => $content,
            'ttl'     => $ttl,
        ];

        if ($priority !== null) {
            $payload['priority'] = $priority;
        }

        return $payload;
    }

    // =========================================================================
    // API + data helpers
    // =========================================================================

    /**
     * SEC-OWN: verify a zone belongs to the given sub-client.
     *
     * Returns the zone array on success, null on failure/mismatch.
     */
    private function fetchOwnZone($api, int $subClientId, int $zoneId): ?array
    {
        if ($zoneId <= 0) return null;
        try {
            $resp = $api->get("/api/v1/zones/{$zoneId}");
            if (!$resp['ok']) return null;
            $z = $resp['data'] ?? null;
            if (!is_array($z)) return null;
            if ((int) ($z['sub_client_id'] ?? 0) !== $subClientId) return null;
            return $z;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * DNSSEC-01: fetch the current DNSSEC state for a zone.
     *
     * Returns null if provider doesn't support DNSSEC (non-2xx).
     *
     * @return array{enabled: bool, algorithm: string|null, ds_records: string[], last_synced_at: string|null}|null
     */
    private function fetchDnssecStatus($api, int $zoneId): ?array
    {
        $resp = $api->get("/api/v1/zones/{$zoneId}/dnssec");
        if (!$resp['ok']) return null;
        $d = $resp['data'] ?? null;
        if (!is_array($d)) return null;
        return [
            'enabled'        => (bool) ($d['enabled'] ?? false),
            'algorithm'      => (isset($d['algorithm']) && $d['algorithm'] !== '') ? (string) $d['algorithm'] : null,
            'ds_records'     => is_array($d['ds_records']) ? array_values($d['ds_records']) : [],
            'last_synced_at' => isset($d['last_synced_at']) ? (string) $d['last_synced_at'] : null,
        ];
    }

    /**
     * NS-CARD-01: fetch the org's nameservers.
     *
     * Cached for 5 minutes in $_SESSION to avoid an API call on every page render
     * (Blesta modules cannot use WHMCS Cache\Store, so session cache is the safe fallback).
     *
     * @return string[] Array of NS hostnames.
     */
    private function fetchNameservers($api, int $subClientId): array
    {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }

        // CACHE-KEY-01: keyed by server + sub-client. Sub-client ids repeat across PanelDNS
        // servers (and orgs), so a key of the id alone showed one server's nameservers for
        // a service on another in the same admin or client session. identityHash() is a
        // truncated hash of the base URL and token, so a rotated token misses too.
        $cacheKey = 'paneldns_ns_' . $api->identityHash() . '_' . $subClientId;
        $cached   = $_SESSION[$cacheKey] ?? null;

        if (is_array($cached) && !empty($cached['ns']) && (time() - (int) ($cached['ts'] ?? 0)) < 300) {
            return $cached['ns'];
        }

        $ns = [];
        try {
            // NS-EFFECTIVE-01: the names new zones actually get (`effective`, 3.152.0+),
            // not the configured white-label names, which may be unverified.
            $ns = $api->orgNameservers();
        } catch (Throwable $e) { /* Non-fatal */ }

        $_SESSION[$cacheKey] = ['ns' => $ns, 'ts' => time()];
        return $ns;
    }

    /**
     * Thin wrapper around GET /api/v1/sub-clients/{id}/summary.
     * Tries two response shapes for compatibility with different API versions.
     */
    private function getSubClientSummary($api, int $subClientId): array
    {
        return $api->getSubClientSummary($subClientId);
    }

    // =========================================================================
    // Internal helpers
    // =========================================================================

    /**
     * @internal test seam: when set, called with the module row instead of building a real
     * client, so the cron tasks can be exercised without HTTP. Never set in production.
     * @var null|\Closure(object): PanelDnsApi
     */
    public static $apiFactory = null;

    private function makeApiFromRow($row): PanelDnsApi
    {
        if (self::$apiFactory !== null) {
            return (self::$apiFactory)($row);
        }
        return $this->makeApi(
            rtrim($row->meta->base_url  ?? '', '/'),
            $row->meta->api_token ?? '',
            $this->getTlsVerify()
        );
    }

    private function makeApi(string $baseUrl, string $token, bool $tlsVerify = true): PanelDnsApi
    {
        require_once dirname(__FILE__) . DS . 'apis' . DS . 'PanelDnsApi.php';
        return new PanelDnsApi($baseUrl, $token, $tlsVerify, $this);
    }

    private function getTlsVerify(): bool
    {
        if (class_exists('Configure')) {
            $v = Configure::get('Blesta.curl_verify_ssl');
            if ($v !== null) {
                return (bool) $v;
            }
        }
        return true;
    }

    private function getSubClientId($service): ?int
    {
        $id = $this->getServiceField($service, 'sub_client_id');
        return ($id && is_numeric($id)) ? (int) $id : null;
    }

    /**
     * Read one stored service field.
     *
     * BLESTA-FIELDS-01: Blesta hands modules $service->fields as a LIST of stdClass
     * {key, value, encrypted} rows (what Module::serviceFieldsToObject() converts). The
     * old reader indexed that list by key, so it never found sub_client_id on a real
     * service. A keyed array or object is still accepted.
     */
    private function getServiceField($service, string $key): ?string
    {
        $fields = $service->fields ?? null;

        if (is_object($fields)) {
            return isset($fields->$key) ? (string) $fields->$key : null;
        }
        if (!is_array($fields)) {
            return null;
        }

        foreach ($fields as $k => $f) {
            if (is_object($f) && isset($f->key)) {
                if ((string) $f->key === $key) {
                    return isset($f->value) ? (string) $f->value : null;
                }
                continue;
            }
            if ($k === $key && is_scalar($f)) {
                return (string) $f;
            }
        }
        return null;
    }

    /**
     * Load the Blesta client record behind an order as a plain array
     * (email, first_name, last_name, company). Empty when unavailable.
     */
    private function loadBlestaClient(array $vars): array
    {
        $clientId = (int) ($vars['client_id'] ?? 0);
        if ($clientId <= 0) {
            return [];
        }
        try {
            if (!isset($this->Clients)) {
                Loader::loadModels($this, ['Clients']);
            }
            $client = $this->Clients->get($clientId, false);
        } catch (Throwable $e) {
            return [];
        }
        if (!is_object($client)) {
            return [];
        }
        return [
            'email'      => (string) ($client->email      ?? ''),
            'first_name' => (string) ($client->first_name ?? ''),
            'last_name'  => (string) ($client->last_name  ?? ''),
            'company'    => (string) ($client->company    ?? ''),
        ];
    }

    /**
     * SEC-LINK-02: admin-facing message for a failed sub-client create.
     */
    private function createFailureMessage(array $resp, string $email): string
    {
        $safeEmail = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');

        switch (PanelDnsApi::emailConflictReason($resp)) {
            case 'owner_email_exists':
            case 'user_email_exists':
                return Language::_('paneldns.!error.create.account_email_exists', true, $safeEmail);
            case 'sub_client_email_exists':
                return Language::_('paneldns.!error.create.sub_client_email_exists', true, $safeEmail);
        }

        return Language::_('paneldns.!error.create.failed', true);
    }

    /**
     * SEC-LINK-03: bind an existing PanelDNS sub-client to an unlinked service.
     *
     * The only path besides addService() that writes sub_client_id. It is admin-only
     * (rendered on the admin service tab), per-service, and keyed by the PanelDNS-issued
     * sub-client ID the admin types — never by email or any Blesta client field. It
     * refuses unless the admin ticks the confirmation, the ID exists in this reseller's
     * PanelDNS org, and no other Blesta service on this server already stores it.
     *
     * @return array{error: ?string, id: ?int, email: ?string}
     */
    private function linkExistingSubClient($service, array $post): array
    {
        $fail = static fn (string $key): array => [
            'error' => Language::_($key, true),
            'id'    => null,
            'email' => null,
        ];

        $raw = trim((string) ($post['link_sub_client_id'] ?? ''));
        if ($raw === '' || !ctype_digit($raw) || (int) $raw <= 0) {
            return $fail('paneldns.admin_actions.link_error_id');
        }
        if ((string) ($post['link_confirm'] ?? '') !== '1') {
            return $fail('paneldns.admin_actions.link_error_confirm');
        }

        $subClientId = (int) $raw;
        $serviceId   = (int) ($service->id ?? 0);
        $row         = $this->getModuleRow();
        if (!$row || $serviceId <= 0) {
            return $fail('paneldns.admin_actions.link_error_lookup');
        }

        $api = $this->makeApiFromRow($row);

        // The reseller token scopes this lookup to the reseller's own org.
        try {
            $resp = $api->getSubClient($subClientId);
        } catch (Throwable $e) {
            return $fail('paneldns.admin_actions.link_error_lookup');
        }
        if (empty($resp['ok']) || !is_array($resp['data'] ?? null)) {
            return $fail((int) ($resp['status'] ?? 0) === 404
                ? 'paneldns.admin_actions.link_error_not_found'
                : 'paneldns.admin_actions.link_error_lookup');
        }

        $others = $this->servicesLinkedTo($row, $subClientId, $serviceId);
        if ($others === null) {
            // Fail closed: an unverifiable link could bind two customers to one account.
            return $fail('paneldns.admin_actions.link_error_lookup');
        }
        if (!empty($others)) {
            return [
                'error' => Language::_('paneldns.admin_actions.link_error_in_use', true, implode(', ', $others)),
                'id'    => null,
                'email' => null,
            ];
        }

        // Store PanelDNS's own email for the sub-client, not a Blesta value.
        $email = (string) ($resp['data']['email'] ?? '');
        if (!$this->storeServiceField($service, 'sub_client_id', (string) $subClientId)) {
            return $fail('paneldns.admin_actions.link_error_store');
        }
        $this->storeServiceField($service, 'sub_client_email', $email);

        $this->log(
            'tabAdminActions.link_existing',
            json_encode(['service_id' => $serviceId, 'sub_client_id' => $subClientId]),
            'output',
            true
        );

        return ['error' => null, 'id' => $subClientId, 'email' => $email];
    }

    /**
     * IDs of other Blesta services on this server row that already store the given
     * sub_client_id. Null when that cannot be determined (callers must fail closed).
     *
     * @return int[]|null
     */
    private function servicesLinkedTo($row, int $subClientId, int $excludeServiceId): ?array
    {
        $moduleId = (int) ($row->module_id ?? 0);
        if ($moduleId <= 0) {
            return null;
        }

        try {
            if (!isset($this->Services)) {
                Loader::loadModels($this, ['Services']);
            }
            $hits = $this->Services->searchServiceFields($moduleId, 'sub_client_id', (string) $subClientId);
        } catch (Throwable $e) {
            $this->log('servicesLinkedTo', $e->getMessage(), 'output', false);
            return null;
        }

        $ids = [];
        foreach ((array) $hits as $hit) {
            $sid = (int) ($hit->id ?? 0);
            if ($sid <= 0 || $sid === $excludeServiceId) {
                continue;
            }
            if (isset($hit->module_row_id) && (int) $hit->module_row_id !== (int) ($row->id ?? 0)) {
                continue; // Another server row, i.e. a different PanelDNS account.
            }

            // Re-check the stored value exactly, in case the search matched loosely.
            // A service that cannot be loaded counts as a conflict.
            try {
                $full = $this->Services->get($sid);
            } catch (Throwable $e) {
                $full = null;
            }
            if (is_object($full) && $this->getServiceField($full, 'sub_client_id') !== (string) $subClientId) {
                continue;
            }
            $ids[] = $sid;
        }

        return $ids;
    }

    /**
     * Write one service field, adding it when the service does not have it yet.
     */
    private function storeServiceField($service, string $key, string $value): bool
    {
        try {
            if (!isset($this->Services)) {
                Loader::loadModels($this, ['Services']);
            }
            $vars = ['key' => $key, 'value' => $value, 'encrypted' => 'false'];
            if ($this->getServiceField($service, $key) !== null) {
                $this->Services->editField((int) $service->id, $vars);
            } else {
                $this->Services->addField((int) $service->id, $vars);
            }
            return empty($this->Services->errors());
        } catch (Throwable $e) {
            $this->log('storeServiceField', $key . ': ' . $e->getMessage(), 'output', false);
            return false;
        }
    }

    /**
     * JS-ESC-01 (3.2.3): a value as a JavaScript string literal, quotes included, for the
     * views' confirm() handlers. The JSON_HEX_* flags turn < > ' " & into unicode escapes,
     * so the literal can close neither a string, an attribute nor a <script>. Inside an
     * HTML attribute, HTML-escape the result too: the browser decodes the attribute before
     * JavaScript sees it. The views used addslashes(htmlspecialchars(…)), HTML escaping
     * inside a JS string (the browser turns &#039; back into a bare ' before the script
     * runs), safe only while no quote reached it. Same helper as paneldns-hostbill 2.5.2.
     */
    public static function jsString(string $v): string
    {
        $json = json_encode($v, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
            | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return $json === false ? '""' : $json;
    }

    /**
     * HTML-escape a string. Shorthand for use inside this file.
     */
    private function h(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    private function getServicesForRow($row): array
    {
        if (!isset($this->Services)) {
            try {
                Loader::loadModels($this, ['Services']);
            } catch (Throwable $e) {
                return [];
            }
        }
        try {
            $results = $this->Services->getList(null, null, 1, null, ['module_row_id' => $row->id ?? 0]);
            return is_array($results) ? $results : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    private function updateServiceStatus(int $serviceId, string $status): void
    {
        try {
            if (!isset($this->Services)) {
                Loader::loadModels($this, ['Services']);
            }
            $this->Services->edit($serviceId, ['status' => $status]);
        } catch (Throwable $e) {
            // Swallow — drift sync is best-effort.
        }
    }

    /**
     * BLESTA-LOAD-03: was `private function getModuleRows()`, redeclaring a method the
     * Module base class already provides (stock modules call `$this->getModuleRows()` and
     * `$this->getModuleRows($vars->module_group)` without defining it). PHP refuses a
     * subclass that narrows an inherited method's visibility, so the class failed to load.
     */
    private function allModuleRows(): array
    {
        $rows = $this->getModuleRows();
        return is_array($rows) ? $rows : [];
    }

    /**
     * BLESTA-LOAD-01: build a view the way Blesta's own module template does
     * (plugin-extension_generator lib/templates/module/module.php.tpl): a View on the
     * module's default view directory, with the Form and Html helpers loaded onto it.
     * The module used to call `$this->makeView()`, which neither it nor the Module base
     * class defines, so every admin screen and client tab fataled.
     */
    private function moduleView(string $name): View
    {
        $this->view = new View($name, 'default');
        $this->view->base_uri = $this->base_uri;
        $this->view->setDefaultView('components' . DS . 'modules' . DS . 'paneldns' . DS);
        Loader::loadHelpers($this, ['Form', 'Html']);

        return $this->view;
    }
}

<?php
/**
 * PanelDNS Blesta Provisioning Module
 *
 * Connects to the PanelDNS Reseller API (/api/v1) using a reseller Bearer
 * token to sell DNS accounts as Blesta products. One Blesta "server row" =
 * one PanelDNS reseller account (base URL + API token).
 *
 * When a Blesta client orders a product, a sub-client is created under the
 * reseller's PanelDNS organisation. The reseller's Blesta admin installs this
 * module and connects it with an API token from Settings → API Tokens in their
 * PanelDNS dashboard (see REQUIRED_SCOPES).
 *
 * Lifecycle mapping:
 *   addService()           → POST /api/v1/sub-clients
 *   suspendService()       → PATCH /api/v1/sub-clients/{id}  {status: "suspended"}
 *   unsuspendService()     → PATCH /api/v1/sub-clients/{id}  {status: "active"}
 *   cancelService()        → DELETE /api/v1/sub-clients/{id}  (or suspend + a deletion date)
 *   uncancelService()      → PATCH /api/v1/sub-clients/{id}  {status: "active"}
 *   changeServicePackage() → PATCH /api/v1/sub-clients/{id}  {zone_limit, max_records}
 *
 * Client tab: full embedded DNS manager (zone list, record editor, DNSSEC, import/export).
 * Admin tab:  sub-client detail + zone list, and an explicit "link existing sub-client by
 *             ID" action for unlinked services.
 * Cron tasks: daily status check; daily deletion of accounts whose grace period ended.
 *
 * SEC-LINK-01 (account linking): a Blesta service is only ever bound to the PanelDNS
 * sub-client whose PanelDNS-issued ID is stored in that service's sub_client_id field.
 * That field is written by exactly two paths: addService() after PanelDNS creates a NEW
 * sub-client, and the admin-only link action in tabAdminActions(). Nothing links by
 * email or by any value from $vars — billing systems do not verify client emails, and
 * $vars on an order carries the customer's own form input.
 *
 * WHITE-LABEL-01: customers never see the name PanelDNS, an API error as it came, or
 * anything about the reseller's own account. API errors go through customerError().
 *
 * The Blesta methods and their arguments follow
 *   https://docs.blesta.com/developers/modules/module-methods
 *   https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
 *
 * The release version is config.json's "version" (UA-VERSION-01); it is not repeated here.
 *
 * @link    https://paneldns.com
 */

use Blesta\Core\Util\Input\Fields\InputFields;

class Paneldns extends Module
{
    /** @var string[] Record types the editor can add and change (enforced server-side) */
    private const ALLOWED_RECORD_TYPES = [
        'A', 'AAAA', 'CNAME', 'MX', 'TXT', 'NS', 'SRV', 'CAA',
        'PTR', 'TLSA', 'SSHFP', 'HTTPS', 'NAPTR', 'ALIAS',
    ];

    /** Types whose value is one host name; a value of `@` means the zone itself. */
    private const HOST_TYPES = ['CNAME', 'MX', 'NS', 'PTR', 'ALIAS'];

    /**
     * RECORD-FORM-01 (3.3.0): the form of each type, input name => label (`dns.field_…`).
     * `priority` and `content` are sent as they are; the other inputs are put together into the
     * record's value (RECORD_LAYOUT).
     */
    private const RECORD_FIELDS = [
        'A'     => ['content' => 'ipv4'],
        'AAAA'  => ['content' => 'ipv6'],
        'CNAME' => ['content' => 'target'],
        'MX'    => ['priority' => 'priority', 'content' => 'mail_server'],
        'TXT'   => ['content' => 'text'],
        'NS'    => ['content' => 'nameserver'],
        'SRV'   => ['priority' => 'priority', 'weight' => 'weight', 'port' => 'port', 'target' => 'target'],
        'CAA'   => ['flags' => 'caa_flags', 'tag' => 'caa_tag', 'value' => 'caa_value'],
        'PTR'   => ['content' => 'target'],
        'TLSA'  => ['usage' => 'tlsa_usage', 'selector' => 'tlsa_selector', 'matching' => 'tlsa_matching', 'data' => 'tlsa_data'],
        'SSHFP' => ['algorithm' => 'sshfp_algorithm', 'digest' => 'sshfp_digest', 'data' => 'sshfp_data'],
        'HTTPS' => ['order' => 'priority', 'target' => 'target', 'params' => 'https_params'],
        'NAPTR' => ['order' => 'naptr_order', 'preference' => 'naptr_preference', 'letters' => 'naptr_flags',
                    'service' => 'naptr_service', 'regexp' => 'naptr_regexp', 'target' => 'naptr_replacement'],
        'ALIAS' => ['content' => 'target'],
    ];

    /** How the inputs of a type make its value, and the pattern that takes a value apart again. */
    private const RECORD_LAYOUT = [
        'SRV'   => ['{weight} {port} {target}', '/^(?<weight>\d{1,5})\s+(?<port>\d{1,5})\s+(?<target>[^\s"]+)$/'],
        'CAA'   => ['{flags} {tag} "{value}"', '/^(?<flags>\d{1,3})\s+(?<tag>[a-z]+)\s+"(?<value>[^"]*)"$/'],
        'TLSA'  => ['{usage} {selector} {matching} {data}',
                    '/^(?<usage>[0-3])\s+(?<selector>[01])\s+(?<matching>[0-2])\s+(?<data>[0-9a-f]{4,})$/i'],
        'SSHFP' => ['{algorithm} {digest} {data}', '/^(?<algorithm>[1-46])\s+(?<digest>[12])\s+(?<data>[0-9a-f]{40,128})$/i'],
        'HTTPS' => ['{order} {target} {params}', '/^(?<order>\d{1,5})\s+(?<target>[^\s"]+)(?:\s+(?<params>\S.*))?$/'],
        'NAPTR' => ['{order} {preference} "{letters}" "{service}" "{regexp}" {target}',
                    '/^(?<order>\d{1,5})\s+(?<preference>\d{1,5})\s+"(?<letters>[^"]*)"\s+"(?<service>[^"]*)"\s+"(?<regexp>[^"]*)"\s+(?<target>[^\s"]+)$/'],
    ];

    /** Inputs with a fixed set of values. The names in brackets are the standards' own (RFC 7218, 4255, 8659). */
    private const RECORD_CHOICES = [
        'tag'       => ['issue' => 'issue', 'issuewild' => 'issuewild', 'iodef' => 'iodef'],
        'usage'     => ['3' => '3 (DANE-EE)', '2' => '2 (DANE-TA)', '1' => '1 (PKIX-EE)', '0' => '0 (PKIX-TA)'],
        'selector'  => ['1' => '1 (SPKI)', '0' => '0 (Cert)'],
        'matching'  => ['1' => '1 (SHA-256)', '2' => '2 (SHA-512)', '0' => '0 (Full)'],
        'algorithm' => ['4' => '4 (Ed25519)', '3' => '3 (ECDSA)', '1' => '1 (RSA)', '6' => '6 (Ed448)', '2' => '2 (DSA)'],
        'digest'    => ['2' => '2 (SHA-256)', '1' => '1 (SHA-1)'],
    ];

    /** Inputs that are whole numbers, and what a new record starts with. */
    private const RECORD_NUMBERS = ['priority' => '10', 'weight' => '0', 'port' => '', 'flags' => '0', 'order' => '1', 'preference' => '10'];

    /**
     * OPTIONS-01 (3.3.0): the configurable options that add to a package's limits, by the
     * option's name in Blesta, and the types whose values are Blesta's own. What a customer
     * types into a text option is never used.
     */
    private const LIMIT_OPTIONS = ['extra_zones' => 'zone_limit', 'extra_records' => 'max_records'];
    private const OPTION_TYPES  = ['select', 'radio', 'checkbox', 'quantity'];

    /** The highest limits PanelDNS accepts for an account. */
    private const LIMIT_MAX = ['zone_limit' => 10000, 'max_records' => 100000];

    /** CACHE-01: how long an answer may be kept in the customer's session. */
    private const CACHE_SECONDS = 300;

    /** EXPIRY-01: a date this near is pointed out. */
    private const EXPIRY_WARN_DAYS = 30;

    /** REDIRECT-URL-01: the answers a redirect can give, and the longest target PanelDNS takes. */
    private const REDIRECT_CODES      = ['301', '302', '307', '308'];
    private const REDIRECT_TARGET_MAX = 2048;

    /** RECORD-NOTE-01: PanelDNS's limit for a record's comment. */
    private const NOTE_MAX = 500;

    /** SETUP-01: the most accounts one run of "set up services" creates. */
    private const SETUP_MAX = 50;

    /** DEFAULT-RECORDS-01: the most default records a package can have. */
    private const DEFAULT_RECORDS_MAX = 20;

    /** @var string[] The token scopes the module needs (TOKEN-CHECK-01). */
    private const REQUIRED_SCOPES = [
        'sub_clients:read', 'sub_clients:write',
        'zones:read', 'zones:write',
        'records:read', 'records:write',
    ];

    /** TOKEN-CHECK-01: staff are warned this many days before the token expires. */
    private const TOKEN_WARN_DAYS = 21;

    /** IMPORT-API-01: PanelDNS's limit for POST /zones/{id}/import (`zone_file` max:51200). */
    private const IMPORT_MAX_CHARS = 51200;

    /** PanelDNS's TTL range for a record. */
    private const TTL_MIN = 60;
    private const TTL_MAX = 86400;

    /** @var string[] Options that are nameserver names, on a server and on a package. */
    private const NS_FIELDS = ['ns1_hostname', 'ns2_hostname', 'ns3_hostname', 'ns4_hostname'];

    /**
     * The client-area request being handled: api, account (sub-client ID), id (service ID),
     * package, row, url, query, form, typed. Set by tabClientUsage().
     */
    private ?object $dnsTab = null;

    public function __construct()
    {
        // BLESTA-LOAD-04: $this->Input is used throughout (row and service validation,
        // every setErrors()). Blesta's module template and stock modules load it here.
        Loader::loadComponents($this, ['Input']);
        // The language file comes first: config.json names its keys.
        Language::loadLang('paneldns', null, dirname(__FILE__) . DS . 'language' . DS);
        $this->loadConfig(dirname(__FILE__) . DS . 'config.json');
        // The default welcome email (getEmailTemplate() reads `Paneldns.email_templates`).
        Configure::load('paneldns', dirname(__FILE__) . DS . 'config' . DS);
    }

    /**
     * MODULE-LOG-01 (3.3.0): Module::log() is protected, so the API client cannot call it.
     * It calls this instead.
     */
    public function logApiCall(string $label, string $data, string $direction, bool $success): void
    {
        $this->log($label, $data, $direction, $success);
    }

    /** One language string, returned; the key's `paneldns.` prefix is added here. */
    private function t(string $key, ...$args): string
    {
        return (string) Language::_('paneldns.' . $key, true, ...$args);
    }

    // =========================================================================
    // Install, upgrade, uninstall and cron (CRON-REG-01)
    // =========================================================================

    /**
     * Blesta runs a module's cron tasks only once the module has registered them.
     * https://docs.blesta.com/developers/modules/module-methods (install, upgrade, cron)
     */
    public function install()
    {
        $this->addCronTasks($this->getCronTasks());
    }

    /**
     * Blesta runs this once per company, so every step is version-gated and safe to repeat.
     * https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
     */
    public function upgrade($current_version)
    {
        // 3.3.0: the first version that registers its cron tasks.
        if (version_compare((string) $current_version, '3.3.0', '<')) {
            $this->addCronTasks($this->getCronTasks());
        }
    }

    public function uninstall($module_id, $last_instance)
    {
        Loader::loadModels($this, ['CronTasks']);

        foreach ($this->getCronTasks() as $task) {
            // This company's run first: deleting the task would take it away.
            $run = $this->CronTasks->getTaskRunByKey($task['key'], $task['dir'], false, $task['task_type']);
            if ($run) {
                $this->CronTasks->deleteTaskRun($run->task_run_id);
            }
            if ($last_instance) {
                $cron_task = $this->CronTasks->getByKey($task['key'], $task['dir'], $task['task_type']);
                if ($cron_task) {
                    $this->CronTasks->deleteTask($cron_task->id, $task['task_type'], $task['dir']);
                }
            }
        }
    }

    /** Blesta calls this for each registered task that is due. */
    public function cron($key)
    {
        switch ($key) {
            case 'paneldns_drift_sync':
                $this->runDriftSync();
                break;
            case 'paneldns_grace_expiry':
                $this->runGraceExpiry();
                break;
        }
    }

    private function getCronTasks(): array
    {
        $tasks = [];
        foreach (['paneldns_drift_sync' => '08:00', 'paneldns_grace_expiry' => '09:00'] as $key => $time) {
            $tasks[] = [
                'key'         => $key,
                'task_type'   => 'module',
                'dir'         => 'paneldns',
                'name'        => $this->t('cron.' . $key),
                'description' => $this->t('cron.' . $key . '_description'),
                'type'        => 'time',
                'type_value'  => $time,
                'enabled'     => 1,
            ];
        }
        return $tasks;
    }

    /**
     * Register the tasks that are missing, and this company's run of each. A task that is
     * already there keeps its settings: staff may have changed its time or switched it off.
     * https://source-docs.blesta.com/classes/CronTasks.html
     */
    private function addCronTasks(array $tasks): void
    {
        Loader::loadModels($this, ['CronTasks']);

        foreach ($tasks as $task) {
            $existing = $this->CronTasks->getByKey($task['key'], $task['dir'], $task['task_type']);
            $task_id  = $existing ? $existing->id : $this->CronTasks->add($task);
            if (!$task_id) {
                $this->Input->setErrors(['cron' => ['add' => $this->t('!error.cron.add', $task['name'])]]);
                return;
            }

            if (!$this->CronTasks->getTaskRunByKey($task['key'], $task['dir'], false, $task['task_type'])) {
                $this->CronTasks->addTaskRun($task_id, ['enabled' => $task['enabled'], 'time' => $task['type_value']]);
            }
        }
    }

    // =========================================================================
    // Module row management (Blesta calls these for the "Servers" admin screen)
    // =========================================================================

    public function manageModule($module, array &$vars)
    {
        // SETUP-01: the page of one server.
        $rowId = (int) ($_GET['pdns_server'] ?? 0);
        foreach ($rowId > 0 ? (array) ($module->rows ?? []) : [] as $row) {
            if ((int) $row->id === $rowId) {
                return $this->renderServerPage($module, $row, $vars);
            }
        }

        $notices = [];
        foreach ((array) ($module->rows ?? []) as $row) {
            $notices[(int) $row->id] = $this->serverNotices($row);
        }

        $view = $this->moduleView('manage_module', ['Widget']);
        $view->set('module', $module);
        $view->set('notices', $notices);
        return $view->fetch();
    }

    public function manageAddRow(array &$vars)
    {
        return $this->serverForm('add', $vars, (int) ($this->getModule()->id ?? 0));
    }

    public function manageEditRow($module_row, array &$vars)
    {
        $values = empty($vars) ? (array) ($module_row->meta ?? []) : $vars;
        // The stored token is never put into the page.
        unset($values['api_token']);

        return $this->serverForm('edit', $values, (int) ($module_row->module_id ?? $this->getModule()->id ?? 0));
    }

    /** The add and edit forms are one view; `$mode` is 'add' or 'edit'. */
    private function serverForm(string $mode, array $values, int $moduleId): string
    {
        $view = $this->moduleView('manage_row', ['Widget']);
        $view->set('mode', $mode);
        $view->set('vars', (object) $values);
        $view->set('module_id', $moduleId);
        $view->set('scopes', self::REQUIRED_SCOPES);
        return $view->fetch();
    }

    public function addModuleRow(array &$vars)
    {
        return $this->saveModuleRow($vars, null);
    }

    /**
     * ROW-EDIT-01 (3.3.0): the edit form says "leave blank to keep the current token", but a
     * blank token was refused. Blank now keeps the stored one, as long as the address stays
     * the same: a stored token must not go to an address nobody entered it for.
     */
    public function editModuleRow($module_row, array &$vars)
    {
        return $this->saveModuleRow($vars, $module_row);
    }

    private function saveModuleRow(array &$vars, ?object $current): array
    {
        $vars['name']      = trim((string) ($vars['name'] ?? ''));
        $vars['base_url']  = rtrim(trim((string) ($vars['base_url'] ?? '')), '/');
        $vars['api_token'] = trim((string) ($vars['api_token'] ?? ''));

        $checked      = $vars;
        $tokenMessage = $this->t('!error.api_token.empty');
        if ($vars['api_token'] === '' && $current !== null) {
            if ($vars['base_url'] === rtrim((string) ($current->meta->base_url ?? ''), '/')) {
                $checked['api_token'] = (string) ($current->meta->api_token ?? '');
            } else {
                $tokenMessage = $this->t('!error.api_token.address_changed');
            }
        }

        $this->Input->setRules([
            'name' => [
                'empty' => ['rule' => 'isEmpty', 'negate' => true, 'message' => $this->t('!error.name.empty')],
            ],
            'base_url' => [
                'format' => ['rule' => [[$this, 'validateBaseUrl']], 'message' => $this->t('!error.base_url.format')],
            ],
            'api_token' => [
                'empty' => ['rule' => 'isEmpty', 'negate' => true, 'message' => $tokenMessage],
            ],
        ] + $this->nameserverRules('%s'));

        if (!$this->Input->validates($checked)) {
            return [];
        }

        $problem = $this->connectionProblem($this->makeApi($checked['base_url'], $checked['api_token']));
        if ($problem !== null) {
            $this->Input->setErrors($problem);
            return [];
        }

        $meta = [];
        foreach (array_merge(['name', 'base_url', 'api_token'], self::NS_FIELDS, ['soa_email']) as $field) {
            // Nameservers and the contact email are not secrets; the token is.
            $meta[] = [
                'key'       => $field,
                'value'     => trim((string) ($checked[$field] ?? '')),
                'encrypted' => $field === 'api_token' ? 1 : 0,
            ];
        }
        return $meta;
    }

    /** API-GUARD-01: https:// only. */
    public function validateBaseUrl($url): bool
    {
        $this->loadApiClass();
        return PanelDnsApi::isHttpsUrl((string) $url);
    }

    public function validateHostnameOrBlank($name): bool
    {
        $name = trim((string) $name);
        return $name === '' || (strlen($name) <= 253
            && preg_match('/^(?=.*[a-z])[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+\.?$/i', $name) === 1);
    }

    public function validateEmailOrBlank($email): bool
    {
        $email = trim((string) $email);
        return $email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Rules for the nameserver and contact email fields; `$field` is '%s' or 'meta[%s]'. */
    private function nameserverRules(string $field): array
    {
        $rules = [];
        foreach (self::NS_FIELDS as $i => $key) {
            $rules[sprintf($field, $key)] = ['format' => [
                'if_set'  => true,
                'rule'    => [[$this, 'validateHostnameOrBlank']],
                'message' => $this->t('!error.nameserver.format', $i + 1),
            ]];
        }
        $rules[sprintf($field, 'soa_email')] = ['format' => [
            'if_set'  => true,
            'rule'    => [[$this, 'validateEmailOrBlank']],
            'message' => $this->t('!error.soa_email.format'),
        ]];
        return $rules;
    }

    // -------------------------------------------------------------------------
    // The API token (TOKEN-CHECK-01)
    // -------------------------------------------------------------------------

    /**
     * What PanelDNS says about the token in use, from GET /api/v1/token.
     *
     * `state`: 'ok', 'refused' (401: expired, revoked or mistyped), 'failed' (no usable
     * answer; `reason` is the API client's) or 'unknown' (an older PanelDNS without that
     * endpoint: nothing to report).
     *
     * @return array{state: string, reason: ?string, restricted: bool, missing: string[], days_left: ?int, has_default_server: ?bool}
     */
    private function tokenReport(PanelDnsApi $api): array
    {
        $report = ['state' => 'failed', 'reason' => null, 'restricted' => false, 'missing' => [],
                   'days_left' => null, 'has_default_server' => null];

        $resp   = $api->getToken();
        $status = (int) ($resp['status'] ?? 0);
        if ($status === 404) {
            return ['state' => 'unknown'] + $report;
        }
        if ($status === 401) {
            return ['state' => 'refused'] + $report;
        }
        $data = $resp['data'] ?? null;
        if (empty($resp['ok']) || !is_array($data) || !is_array($data['scopes'] ?? null)) {
            return ['reason' => $resp['reason'] ?? null] + $report;
        }

        $scopes = array_map('strval', array_filter($data['scopes'], 'is_scalar'));
        return [
            'state'              => 'ok',
            'reason'             => null,
            'restricted'         => !empty($data['restricted']),
            'missing'            => in_array('*', $scopes, true) ? [] : array_values(array_diff(self::REQUIRED_SCOPES, $scopes)),
            'days_left'          => is_numeric($data['days_left'] ?? null) ? (int) $data['days_left'] : null,
            'has_default_server' => array_key_exists('default_dns_server', $data) ? is_array($data['default_dns_server']) : null,
        ];
    }

    /**
     * Why this address and token cannot be saved, as Input errors, or null when they work.
     * Up to 3.2.x the check asked an endpoint that needs no scope, so a token that could not
     * do the job was accepted, and every failure said the same thing.
     */
    private function connectionProblem(PanelDnsApi $api): ?array
    {
        $report = $this->tokenReport($api);
        $reason = $report['reason'];

        if ($report['state'] === 'unknown') {
            // An older PanelDNS: all it can say is whether the token is accepted.
            $resp = $api->getLicenceStatus();
            if (!empty($resp['ok']) && is_array($resp['data'] ?? null)) {
                return null;
            }
            $report['state'] = (int) ($resp['status'] ?? 0) === 401 ? 'refused' : 'failed';
            $reason          = $resp['reason'] ?? null;
        }

        if ($report['state'] === 'refused') {
            return ['api_token' => ['valid' => $this->t('!error.api_token.refused')]];
        }
        if ($report['state'] === 'failed') {
            return ['base_url' => ['connection' => $this->t(match ($reason) {
                PanelDnsApi::REASON_UNRESOLVED => '!error.base_url.not_found',
                PanelDnsApi::REASON_NOT_PUBLIC => '!error.base_url.not_public',
                default                        => '!error.base_url.no_answer',
            })]];
        }
        if ($report['restricted']) {
            return ['api_token' => ['restricted' => $this->t('!error.api_token.restricted')]];
        }
        if ($report['missing'] !== []) {
            return ['api_token' => ['scopes' => $this->t('!error.api_token.scopes', implode(', ', $report['missing']))]];
        }
        return null;
    }

    /**
     * What staff should know about a server's token, for the server list, the service's admin
     * tab and the daily log. Kept in the session for five minutes, so opening a page does not
     * call PanelDNS every time.
     *
     * @return string[]
     */
    private function serverNotices(object $row, bool $useCache = true): array
    {
        $api    = $this->makeApiFromRow($row);
        $key    = 'paneldns_token_' . $api->identityHash();
        $report = null;

        if ($useCache) {
            $this->startSession();
            $cached = $_SESSION[$key] ?? null;
            if (is_array($cached) && time() - (int) ($cached['ts'] ?? 0) < 300) {
                $report = $cached['report'];
            }
        }
        if ($report === null) {
            $report = $this->tokenReport($api);
            if ($useCache) {
                $_SESSION[$key] = ['ts' => time(), 'report' => $report];
            }
        }

        if ($report['state'] === 'refused') {
            return [$this->t('server_notice.refused')];
        }
        if ($report['state'] === 'failed') {
            return [$this->t('server_notice.failed')];
        }

        $notices = [];
        if ($report['restricted']) {
            $notices[] = $this->t('server_notice.restricted');
        }
        if ($report['missing'] !== []) {
            $notices[] = $this->t('server_notice.scopes', implode(', ', $report['missing']));
        }
        if ($report['days_left'] !== null && $report['days_left'] <= self::TOKEN_WARN_DAYS) {
            $notices[] = $this->t('server_notice.expires', max(0, $report['days_left']));
        }
        if ($report['has_default_server'] === false) {
            $notices[] = $this->t('server_notice.no_default_server');
        }
        return $notices;
    }

    // =========================================================================
    // Packages (PACKAGE-SAVE-01)
    // =========================================================================

    /** The package options and their defaults: what addPackage() stores. */
    private const PACKAGE_FIELDS = [
        'zone_limit'    => '0',
        'max_records'   => '0',
        'dns_server_id' => '',
        'ns1_hostname'  => '',
        'ns2_hostname'  => '',
        'ns3_hostname'  => '',
        'ns4_hostname'  => '',
        'soa_email'     => '',
        'grace_period'  => '0',
        // Each of these is off until it is set.
        'default_records' => '',
        'url_redirects'   => '0',
        'dmarc_reports'   => '',
        'query_totals'    => '',
        'domain_zones'    => '',
    ];

    /** Package options that are not one line of text. */
    private const PACKAGE_TEXTAREAS  = ['default_records'];
    private const PACKAGE_CHECKBOXES = ['dmarc_reports', 'query_totals', 'domain_zones'];

    /** Fields shown when an admin configures a package. */
    public function getPackageFields($vars = null)
    {
        $fields = new InputFields();
        $ranges = [
            'zone_limit' => [0, self::LIMIT_MAX['zone_limit']], 'max_records' => [0, self::LIMIT_MAX['max_records']],
            'dns_server_id' => [1, 9999999999], 'grace_period' => [0, 365], 'url_redirects' => [0, 100],
        ];

        foreach (self::PACKAGE_FIELDS as $key => $default) {
            $id         = 'paneldns_' . $key;
            $value      = $this->packageOption($vars, $key, $default);
            $attributes = ['id' => $id, 'class' => 'form-control'];

            $label = $fields->label($this->t('package_fields.' . $key), $id);
            if (in_array($key, self::PACKAGE_TEXTAREAS, true)) {
                $label->attach($fields->fieldTextarea("meta[{$key}]", $value, $attributes + ['rows' => '4', 'spellcheck' => 'false']));
            } elseif (in_array($key, self::PACKAGE_CHECKBOXES, true)) {
                $label->attach($fields->fieldCheckbox("meta[{$key}]", '1', $value === '1', ['id' => $id]));
            } else {
                $attributes += isset($ranges[$key])
                    ? ['type' => 'number', 'min' => (string) $ranges[$key][0], 'max' => (string) $ranges[$key][1]]
                    : ['maxlength' => '253'];
                $label->attach($fields->fieldText("meta[{$key}]", $value, $attributes));
            }
            $label->attach($fields->tooltip($this->t('package_fields.' . $key . '_note', self::DEFAULT_RECORDS_MAX)));
            $fields->setField($label);
        }

        return $fields;
    }

    /**
     * One package option, trimmed; `$default` when it was never saved. Reads both the form's
     * `$vars` (meta as an array) and a stored package (meta as an object).
     */
    private function packageOption($package, string $key, string $default = ''): string
    {
        $meta = (array) ($package->meta ?? []);
        return trim((string) ($meta[$key] ?? $default));
    }

    /**
     * PACKAGE-SAVE-01 (3.3.0): Blesta stores exactly what this returns. It returned nothing,
     * so no package option was ever saved.
     * https://docs.blesta.com/developers/modules/module-methods (addPackage)
     */
    public function addPackage(?array $vars = null)
    {
        $vars         = (array) $vars;
        $vars['meta'] = (array) ($vars['meta'] ?? []);

        $this->Input->setRules($this->getPackageRules());
        if (!$this->Input->validates($vars)) {
            return [];
        }
        $records = $this->parseDefaultRecords((string) ($vars['meta']['default_records'] ?? ''), 'example.com');
        if ($records['error'] !== null) {
            $this->Input->setErrors(['meta[default_records]' => ['format' => $records['error']]]);
            return [];
        }

        $meta = [];
        foreach (self::PACKAGE_FIELDS as $key => $default) {
            $value  = trim((string) ($vars['meta'][$key] ?? ''));
            $meta[] = ['key' => $key, 'value' => $value === '' ? $default : $value, 'encrypted' => 0];
        }
        return $meta;
    }

    public function editPackage($package, ?array $vars = null)
    {
        return $this->addPackage($vars);
    }

    private function getPackageRules(): array
    {
        // A blank field means its default, so each pattern also accepts an empty value.
        $matches = static fn (string $pattern, string $message): array => [
            'format' => ['if_set' => true, 'rule' => ['matches', $pattern], 'message' => $message],
        ];
        return [
            'meta[zone_limit]'    => $matches('/^\s*(\d{1,4}|10000)?\s*$/', $this->t('!error.zone_limit.format', self::LIMIT_MAX['zone_limit'])),
            'meta[max_records]'   => $matches('/^\s*(\d{1,5}|100000)?\s*$/', $this->t('!error.max_records.format', self::LIMIT_MAX['max_records'])),
            'meta[dns_server_id]' => $matches('/^\s*([1-9]\d{0,9})?\s*$/', $this->t('!error.dns_server_id.format')),
            // GRACE-01: whole days, 0 to 365.
            'meta[grace_period]'  => $matches(
                '/^\s*(\d{1,2}|[12]\d{2}|3[0-5]\d|36[0-5])?\s*$/',
                $this->t('!error.grace_period.format')
            ),
            'meta[url_redirects]' => $matches('/^\s*(\d{1,2}|100)?\s*$/', $this->t('!error.url_redirects.format')),
        ] + $this->nameserverRules('meta[%s]');
    }

    // =========================================================================
    // Service fields on the order and "add service" forms (SERVICE-FIELDS-01)
    // =========================================================================

    /**
     * The email the DNS account is created with. PanelDNS allows an address once per
     * reseller, so a client's second DNS service needs a different one. It is only ever used
     * to CREATE an account (SEC-LINK-01), never to find one.
     * https://docs.blesta.com/developers/modules/module-methods (getAdminAddFields)
     */
    private function emailField($vars, string $note): InputFields
    {
        $fields = new InputFields();
        $label  = $fields->label($this->t('service_fields.sub_client_email'), 'pdns_sub_client_email');
        $label->attach($fields->fieldText(
            'sub_client_email',
            ((array) $vars)['sub_client_email'] ?? null,
            ['id' => 'pdns_sub_client_email', 'class' => 'form-control', 'type' => 'email', 'maxlength' => '255', 'autocomplete' => 'email']
        ));
        $label->attach($fields->tooltip($note));
        $fields->setField($label);
        return $fields;
    }

    public function getAdminAddFields($package, $vars = null)
    {
        return $this->emailField($vars, $this->t('service_fields.sub_client_email_admin_note'));
    }

    public function getClientAddFields($package, $vars = null)
    {
        return $this->emailField($vars, $this->t('service_fields.sub_client_email_client_note'));
    }

    /** The email can be changed only until the account exists; editService() enforces that. */
    public function getAdminEditFields($package, $vars = null)
    {
        return empty(((array) $vars)['sub_client_id'])
            ? $this->emailField($vars, $this->t('service_fields.sub_client_email_admin_note'))
            : new InputFields();
    }

    /**
     * BLESTA-LOAD-05: Blesta treats the return as pass/fail; the messages are read from
     * `$this->Input`. A blank email means "use the client's own".
     */
    public function validateService($package, ?array $vars = null)
    {
        $vars = (array) $vars;
        $this->Input->setRules(['sub_client_email' => ['format' => [
            'if_set'  => true,
            'rule'    => [[$this, 'validateEmailOrBlank']],
            'message' => $this->t('!error.sub_client_email.format'),
        ]]]);
        return $this->Input->validates($vars);
    }

    public function validateServiceEdit($service, ?array $vars = null)
    {
        return $this->validateService(null, $vars);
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
     * WELCOME-01 (3.3.0): the module sends no email of its own. Blesta sends the package's
     * welcome email, and the fields returned here are its {service.…} tags.
     */
    public function addService($package, ?array $vars = null, $parent_package = null, $parent_service = null, $status = 'pending')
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
            return $this->newServiceFields('', trim((string) ($vars['sub_client_email'] ?? '')), []);
        }
        return $this->provision($package, $vars, $this->chosenExtras($package, $vars));
    }

    /** createAccount() for one service on the module's current server; a failure goes to Input. */
    private function provision($package, array $vars, array $extras): ?array
    {
        $made = $this->createAccount($this->getModuleRow(), $package, $vars, $extras);
        if ($made['errors'] !== []) {
            $this->Input->setErrors($made['errors']);
        }
        return $made['fields'];
    }

    /**
     * Create the sub-client. `$extras` never comes straight from `$vars`: see chosenExtras().
     *
     * @param array<string, int> $extras
     * @return array{fields: ?array, errors: array, status: int, conflict: bool} `fields` for the
     *         service, or null with why not; `status` is PanelDNS's answer (0 = it was not asked)
     */
    private function createAccount($row, $package, array $vars, array $extras): array
    {
        $refuse = static fn (string $field, string $rule, string $why, array $resp = []): array => [
            'fields'   => null,
            'errors'   => [$field => [$rule => $why]],
            'status'   => (int) ($resp['status'] ?? 0),
            'conflict' => $resp !== [] && PanelDnsApi::emailConflictReason($resp) !== null,
        ];
        if (!$row) {
            return $refuse('module', 'no_server', $this->t('!error.module_row.missing'));
        }

        $api = $this->makeApiFromRow($row);

        // LICENCE-BLESTA-01: gate provisioning on an active PanelDNS subscription.
        //
        // Only creating a sub-client is gated. suspendService, unsuspendService, cancelService
        // and every read path stay open deliberately: an expired subscription must not
        // strand existing customers or block an orderly wind-down. It is also checked
        // AFTER addService()'s no-provision early return, and the admin-tab "link existing
        // sub-client" action is not gated, so attaching an existing sub-client keeps
        // working while provisioning is locked.
        require_once dirname(__FILE__) . DS . 'apis' . DS . 'PanelDnsLicenceCheck.php';
        $licenceError = PanelDnsLicenceCheck::gateOrError($api);
        if ($licenceError !== null) {
            return $refuse('module', 'licence', $licenceError);
        }

        // Derive sub-client name + email from the Blesta client record. Blesta passes
        // client_id, not a client array, so the record is loaded here.
        //
        // The email is customer-controlled (Blesta does not verify it). That is safe
        // ONLY because it is used to CREATE a new sub-client — PanelDNS rejects a
        // duplicate within the reseller org and never hands back an existing account.
        // It must never be used to look up or select an existing PanelDNS record.
        $client = $this->loadBlestaClient($vars);
        $email  = trim((string) ($vars['sub_client_email'] ?? ''));
        $email  = $email !== '' ? $email : trim($client['email'] ?? '');
        $name   = trim($client['company'] ?? '')
            ?: (trim(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? '')) ?: $email);

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $refuse('sub_client_email', 'format', $this->t('!error.sub_client_email.format'));
        }

        // GDPR-01 / CONSENT-API-01: stamp consent at creation.
        $resp = $api->createSubClient(['name' => $name, 'email' => $email]
            + $this->packageLimits($package, $extras) + $this->consentFields($api));

        if (!$resp['ok']) {
            // SEC-LINK-02: an email collision is reported to the admin and provisioning
            // stops. Never retry with a modified email, and never look the existing
            // account up to link it — that is exactly the takeover this prevents.
            return $refuse('api', 'create', $this->createFailureMessage($resp, $email), $resp);
        }

        $subClientId = (int) ($resp['data']['id'] ?? 0);
        if ($subClientId <= 0) {
            return $refuse('api', 'no_id', $this->t('!error.create.no_id'), $resp);
        }

        return [
            'fields'   => $this->newServiceFields((string) $subClientId, $email, $this->generalNameservers($api, $package, $row)),
            'errors'   => [],
            'status'   => (int) $resp['status'],
            'conflict' => false,
        ];
    }

    /** The fields of a newly added service, as Blesta stores them. */
    private function newServiceFields(string $subClientId, string $email, array $nameservers): array
    {
        $fields = [];
        foreach ([
            'sub_client_id'         => $subClientId,
            'sub_client_email'      => $email,
            // For the welcome email's {service.nameservers} tag.
            'nameservers'           => implode(', ', $nameservers),
            'grace_period_deadline' => '',
        ] as $key => $value) {
            $fields[] = ['key' => $key, 'value' => $value, 'encrypted' => 0];
        }
        return $fields;
    }

    /**
     * The package's limits plus the extras the customer bought.
     *
     * @param array<string, int> $extras LIMIT_OPTIONS name => number
     * @return array{zone_limit: int, max_records: int} 0 = the reseller's own plan limit
     */
    private function packageLimits($package, array $extras = []): array
    {
        $limits = [];
        foreach (self::LIMIT_OPTIONS as $option => $key) {
            $limit = (int) $this->packageOption($package, $key, '0');
            // 0 leaves it to the reseller's own plan, so there is no number to add to.
            $limits[$key] = $limit > 0 ? min($limit + max(0, $extras[$option] ?? 0), self::LIMIT_MAX[$key]) : 0;
        }
        return $limits;
    }

    /**
     * OPTIONS-01: the package's own configurable options that add to a limit, by name.
     * https://source-docs.blesta.com/classes/PackageOptions.html (getByPackageId)
     *
     * @return array<string, object>
     */
    private function limitOptions($package): array
    {
        $packageId = (int) ($package->id ?? 0);
        if ($packageId <= 0) {
            return [];
        }
        try {
            Loader::loadModels($this, ['PackageOptions']);
            $all = $this->PackageOptions->getByPackageId($packageId);
        } catch (Throwable $e) {
            $this->log('limitOptions', $e->getMessage(), 'output', false);
            return [];
        }

        $options = [];
        foreach (is_array($all) ? $all : [] as $option) {
            $name = (string) ($option->name ?? '');
            if (isset(self::LIMIT_OPTIONS[$name]) && in_array($option->type ?? '', self::OPTION_TYPES, true)) {
                $options[$name] = $option;
            }
        }
        return $options;
    }

    /**
     * OPTIONS-01: the extras chosen on an order or an edit. `$vars['configoptions']` is
     * name => value; a value counts only when it is one of that option's own values in Blesta,
     * or, for a quantity, within its range.
     * https://docs.blesta.com/guides/configurable-options
     * https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md (9.1)
     *
     * @return array<string, int>
     */
    private function chosenExtras($package, array $vars): array
    {
        $chosen = array_intersect_key((array) ($vars['configoptions'] ?? []), self::LIMIT_OPTIONS);
        $extras = [];
        foreach ($chosen === [] ? [] : $this->limitOptions($package) as $name => $option) {
            $number = self::wholeNumber($chosen[$name] ?? null);
            if ($number === null || $number === 0) {
                continue;
            }
            if ($this->isOptionValue($option, $number)) {
                $extras[$name] = $number;
            } else {
                $this->log('chosenExtras', 'The value of the option ' . $name . ' is not one of its values in Blesta, so it was not used.', 'output', false);
            }
        }
        return $extras;
    }

    /** https://source-docs.blesta.com/classes/PackageOptions.html (getValues) */
    private function isOptionValue(object $option, int $number): bool
    {
        foreach ((array) $this->PackageOptions->getValues((int) $option->id) as $value) {
            if ($option->type !== 'quantity') {
                if ((string) ($value->value ?? '') === (string) $number) {
                    return true;
                }
                continue;
            }
            $min  = (int) ($value->min ?? 0);
            $step = max(1, (int) ($value->step ?? 1));
            if ($number >= $min && ($number - $min) % $step === 0
                && (!is_numeric($value->max ?? null) || $number <= (int) $value->max)) {
                return true;
            }
        }
        return false;
    }

    /**
     * OPTIONS-01: the extras a service has, from the options Blesta stored with it.
     * https://source-docs.blesta.com/classes/Services.html (get)
     *
     * @return array<string, int>
     */
    private function storedExtras($service): array
    {
        $extras = [];
        foreach ((array) ($service->options ?? []) as $option) {
            $name = (string) ($option->option_name ?? '');
            $type = (string) ($option->option_type ?? '');
            if (isset(self::LIMIT_OPTIONS[$name]) && in_array($type, self::OPTION_TYPES, true)) {
                $extras[$name] = self::wholeNumber($type === 'quantity' ? ($option->qty ?? null) : ($option->option_value ?? null)) ?? 0;
            }
        }
        return $extras;
    }

    /** A whole number from 0 to 999999, or null for anything else. */
    private static function wholeNumber($value): ?int
    {
        return is_scalar($value) && preg_match('/^\d{1,6}$/', (string) $value) === 1 ? (int) $value : null;
    }

    /**
     * GDPR-01 / CONSENT-API-01: the create-payload fields that make PanelDNS record consent.
     *
     * PanelDNS records it only when the create carries both `terms_acknowledged` and
     * `terms_version`. The version is GET /api/v1/legal-version's top-level `version`;
     * without one, nothing is sent and the sub-client is created without a consent record
     * (non-fatal).
     *
     * @return array{terms_acknowledged?: true, terms_version?: string}
     */
    private function consentFields(PanelDnsApi $api): array
    {
        $resp    = $api->get('/api/v1/legal-version');
        $version = $resp['ok'] ? trim((string) ($resp['data']['version'] ?? '')) : '';

        return $version === '' ? [] : ['terms_acknowledged' => true, 'terms_version' => $version];
    }

    /**
     * A service that has no account yet can have its account email changed. One that has gets
     * the limits of the options now chosen (OPTIONS-01); a lower limit deletes nothing. Null
     * keeps the stored fields.
     *
     * Blesta passes `configoptions` only when the edit is about them, and then it is all of
     * them: https://source-docs.blesta.com/classes/Services.html (edit)
     */
    public function editService($package, $service, array $vars = [], $parent_package = null, $parent_service = null)
    {
        $id = $this->getSubClientId($service);
        if ($id) {
            if (is_array($vars['configoptions'] ?? null) && ($vars['use_module'] ?? 'true') !== 'false'
                && $this->limitOptions($package) !== []) {
                $this->sendLimits($id, $this->packageLimits($package, $this->chosenExtras($package, $vars)));
            }
            return null;
        }

        if (!isset($vars['sub_client_email'])
            || !$this->validateServiceEdit($service, $vars)) {
            return null;
        }
        return $this->serviceFieldsWith($service, ['sub_client_email' => trim((string) $vars['sub_client_email'])]);
    }

    /**
     * USE-MODULE-01: "use module: no" is Blesta's to apply. Services::suspend(), unsuspend()
     * and cancel() take `use_module` themselves; it is not a service field, so the check
     * these methods used to make on the service could never be true.
     * https://source-docs.blesta.com/classes/Services.html
     */
    public function suspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        $this->setUpstreamStatus($service, 'suspended', '!error.suspend');
        return null;
    }

    public function unsuspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        $this->setUpstreamStatus($service, 'active', '!error.unsuspend');
        return null;
    }

    private function setUpstreamStatus($service, string $status, string $errorKey): void
    {
        $id = $this->getSubClientId($service);
        if (!$id) {
            $this->Input->setErrors(['service' => ['no_id' => $this->t('!error.service.not_linked')]]);
            return;
        }

        $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, ['status' => $status]);
        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['status' => $this->staffError($resp, $errorKey)]]);
        }
    }

    /**
     * Cancel (terminate) a PanelDNS sub-client.
     *
     * GRACE-01: with a grace period the sub-client is suspended and the deletion date is
     * stored on the service; the paneldns_grace_expiry task deletes it once that date has
     * passed, if the service is still cancelled then.
     *
     * CANCEL-SAFE-01 (3.3.0): a suspend that fails stops the cancellation (it was ignored),
     * and an account another live service uses is left alone.
     */
    public function cancelService($package, $service, $parent_package = null, $parent_service = null)
    {
        $id = $this->getSubClientId($service);
        if (!$id) {
            return null; // Nothing to delete — treat as success.
        }

        $row  = $this->getModuleRow();
        $live = $this->liveServicesLinkedTo($row, $id, (int) ($service->id ?? 0));
        if ($live === null) {
            $this->Input->setErrors(['service' => ['linked' => $this->t('!error.cancel.lookup')]]);
            return null;
        }
        if ($live !== []) {
            $this->log('cancelService', 'Account ' . $id . ' is also used by service '
                . implode(', ', $live) . ', so it was left as it is.', 'output', true);
            return null;
        }

        $api       = $this->makeApiFromRow($row);
        $graceDays = (int) $this->packageOption($package, 'grace_period', '0');

        if ($graceDays <= 0) {
            $resp = $api->deleteSubClient($id);
            if (!$resp['ok'] && $resp['status'] !== 404) {
                $this->Input->setErrors(['api' => ['delete' => $this->staffError($resp, '!error.cancel.delete')]]);
            }
            return null;
        }

        $resp = $api->patchSubClient($id, ['status' => 'suspended']);
        if ($resp['status'] === 404) {
            return null; // Already gone.
        }
        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['suspend' => $this->staffError($resp, '!error.cancel.suspend')]]);
            return null;
        }

        // Returned rather than written with editField(): Blesta stores it with the
        // cancellation, and a service made before 3.3.0 may not have the field yet.
        return $this->serviceFieldsWith($service, ['grace_period_deadline' => date('Y-m-d', strtotime("+{$graceDays} days"))]);
    }

    /**
     * Restore a cancelled service (Services::unCancel()): the account works again and its
     * deletion date goes. When the account is already deleted, a new, empty one is made and
     * staff are told.
     * https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
     */
    public function uncancelService($package, $service, array $vars = [], $parent_package = null, $parent_service = null)
    {
        $id = $this->getSubClientId($service);

        if (($vars['use_module'] ?? 'true') === 'false') {
            return $this->serviceFieldsWith($service, ['grace_period_deadline' => '']);
        }

        if ($id) {
            $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, ['status' => 'active']);
            if ($resp['ok']) {
                return $this->serviceFieldsWith($service, ['grace_period_deadline' => '']);
            }
            if ($resp['status'] !== 404) {
                $this->Input->setErrors(['api' => ['uncancel' => $this->staffError($resp, '!error.uncancel')]]);
                return null;
            }
        }

        $fields = $this->provision($package, [
            'client_id'        => $vars['client_id'] ?? $service->client_id ?? null,
            'sub_client_email' => (string) $this->getServiceField($service, 'sub_client_email'),
        ], $this->storedExtras($service));
        if (is_array($fields) && $id) {
            $this->setMessage('notice', $this->t('uncancel.recreated'));
        }
        return $fields;
    }

    /**
     * Change the zone/record limits on an existing sub-client.
     * Called by Blesta when the client upgrades or downgrades their plan.
     */
    public function changeServicePackage($package_from, $package_to, $service, $parent_package = null, $parent_service = null)
    {
        $id = $this->getSubClientId($service);
        if (!$id) {
            $this->Input->setErrors(['service' => ['no_id' => $this->t('!error.service.not_linked')]]);
            return null;
        }

        // OPTIONS-01: the extras carry over when the new package has the same options.
        $extras = $this->storedExtras($service);
        if ($extras !== []) {
            $extras = array_intersect_key($extras, $this->limitOptions($package_to));
        }
        $this->sendLimits($id, $this->packageLimits($package_to, $extras));
        return null;
    }

    private function sendLimits(int $id, array $limits): void
    {
        $resp = $this->makeApiFromRow($this->getModuleRow())->patchSubClient($id, $limits);
        if (!$resp['ok']) {
            $this->Input->setErrors(['api' => ['change_package' => $this->staffError($resp, '!error.change_package')]]);
        }
    }

    // =========================================================================
    // Client area tab — embedded DNS manager
    // =========================================================================

    public function getClientTabs($package): array
    {
        return [
            'tabClientUsage' => ['name' => $this->t('tab_client_usage'), 'icon' => 'fas fa-globe'],
        ];
    }

    /**
     * Renders the DNS tab in the client area.
     *
     * Dispatches GET views (`?pdns=…`) and POST actions (`pdns_action`) for the embedded DNS
     * manager: zone list, record editor, zone create/import/export, DNSSEC, sign-in.
     *
     * 1. Rate limit (60 requests a minute per account, session-based).
     * 2. POST: check the module's own token, run the action. An action that worked redirects
     *    (REDIRECT-01), so a page reload cannot repeat it; one that failed shows its form
     *    again with what was typed.
     * 3. GET: show the page asked for; the overview by default.
     *
     * zone-export and the sign-in action end the request themselves (sendFile(), redirect()).
     */
    public function tabClientUsage($package, $service, ?array $get = null, ?array $post = null, ?array $files = null): string
    {
        $id = $this->getSubClientId($service);
        if (!$id) {
            return $this->dressed('<div class="alert alert-info" role="status">' . $this->h($this->t('client_usage.not_provisioned')) . '</div>');
        }

        $row       = $this->getModuleRow();
        $serviceId = (int) ($service->id ?? 0);

        $this->dnsTab = (object) [
            'api'     => $this->makeApiFromRow($row),
            'account' => $id,
            'id'      => $serviceId,
            'package' => $package,
            'row'     => $row,
            // TAB-URL-01 (3.3.0): the tab's own address. The links were `?…` alone and the
            // forms had no address, which only worked when the page's URL was already this.
            // https://github.com/blesta/module-cyberpanel (tab_client_actions.pdt)
            'url'     => $this->base_uri . 'services/manage/' . $serviceId . '/tabClientUsage/',
            'query'   => $get ?? $_GET,
            'form'    => $post ?? $_POST,
            // What was typed into a form whose action failed, for that form to show again, and
            // what is wrong with which field: name => message.
            'typed'   => [],
            'wrong'   => [],
        ];

        // RATE-01: check rate limit before any work.
        if ($this->rateLimit($id)) {
            return $this->clientMessage($this->t('dns.error_rate_limit'));
        }

        // FORM-FIELD-01 (3.2.3): every client-area form posts `pdns_action` (as the admin tab
        // posts `pdns_admin_action`).
        $action = $this->dnsTab->form['pdns_action'] ?? null;
        if ($action === null) {
            return $this->renderPage();
        }

        // CSRF-01: verify token on every POST.
        if (!$this->csrfVerify($serviceId)) {
            return $this->clientMessage($this->t('dns.error_csrf'));
        }

        $this->forgetCached();
        return match ((string) $action) {
            'do-open-portal'   => $this->doOpenPortal(),
            'do-zone-create'   => $this->doZoneCreate(),
            'do-zone-delete'   => $this->doZoneDelete(),
            'do-zone-import'   => $this->doZoneImport(),
            'do-record-create' => $this->doRecordCreate(),
            'do-record-update' => $this->doRecordUpdate(),
            'do-record-delete' => $this->doRecordDelete(),
            'do-dnssec-toggle' => $this->doDnssecToggle(),
            'do-dnssec-check'  => $this->doDnssecCheck(),
            'do-redirect-create' => $this->doRedirectCreate(),
            'do-redirect-update' => $this->doRedirectUpdate(),
            'do-redirect-delete' => $this->doRedirectDelete(),
            default            => $this->renderOverview(),
        };
    }

    /** The page the query string asks for. */
    private function renderPage(): string
    {
        return match ($this->dnsTab->query['pdns'] ?? null) {
            'zones'       => $this->renderZones(),
            'records'     => $this->renderRecords(),
            'nameservers' => $this->renderNameservers(),
            'zone-create' => $this->renderZoneCreate(),
            'zone-import' => $this->renderZoneImport(),
            'zone-export' => $this->doZoneExport(),
            'zone-delete', 'record-delete', 'redirect-delete' => $this->renderDelete((string) $this->dnsTab->query['pdns']),
            'redirects'   => $this->renderRedirects(),
            'dmarc'       => $this->renderDmarc(),
            'queries'     => $this->renderQueries(),
            default       => $this->renderOverview(),
        };
    }

    /** One sentence and nothing else, for a request that is not carried out at all. */
    private function clientMessage(string $text): string
    {
        return $this->dressed('<div class="alert alert-danger" role="alert">' . $this->h($text) . '</div>');
    }

    /**
     * A client-area page: its own variables plus what every page needs. A page about one zone
     * sets `zone`; the band at the top then shows that zone's name, state and pages.
     *
     * @param string $tab the page of the band or the menu this one belongs to
     */
    private function clientView(string $name, string $tab, array $vars): string
    {
        $view = $this->moduleView($name);
        foreach ($vars + [
            'tab'             => $tab,
            'zone'            => null,
            'state'           => isset($vars['zone']) ? $this->zoneState($vars['zone']) : null,
            'wrong'           => $this->dnsTab->wrong,
            'tab_url'         => $this->dnsTab->url,
            'zone_extras'     => $this->zoneExtras(),
            'typed'           => $this->dnsTab->typed,
            'flash_messages'  => $this->flashMessages($this->dnsTab->id),
            'csrf'            => $this->csrfToken($this->dnsTab->id),
        ] as $key => $value) {
            $view->set($key, $value);
        }
        return $this->dressed($view->fetch());
    }

    /**
     * LOOK-01 (3.4.0): a page with the module's own style and script around it. Both are
     * printed with the page, so nothing is loaded from anywhere and nothing has to be reachable
     * in the module's folder. Every rule is under .dnsm, so Blesta's own pages stay as they are.
     */
    private function dressed(string $html, string $class = ''): string
    {
        return self::lookStart($class) . $html . self::lookEnd();
    }

    /** The two halves of dressed(), for a view that is inside a box of Blesta's own. */
    public static function lookStart(string $class = ''): string
    {
        return '<div class="' . trim('dnsm ' . $class) . '"><style>' . self::lookFile('css/dns.css') . '</style>';
    }

    public static function lookEnd(): string
    {
        return '<script>' . self::lookFile('js/dns.js') . '</script></div>';
    }

    /** One of the module's own files, without its comments. */
    private static function lookFile(string $path): string
    {
        return trim((string) preg_replace('~/\*.*?\*/\s*~s', '', (string) file_get_contents(__DIR__ . '/views/default/' . $path)));
    }

    // -------------------------------------------------------------------------
    // Pages
    // -------------------------------------------------------------------------

    private function renderOverview(): string
    {
        $overview = $this->cached('overview', function (): ?array {
            $summary = $this->accountSummary();
            $zones   = $this->dnsTab->api->get('/api/v1/zones', ['sub_client_id' => $this->dnsTab->account]);
            if ($summary === null || !$zones['ok']) {
                return null;
            }

            // OVERVIEW-VARS-01: up to 5 zones that need attention, from the first page of zones.
            $attention = [];
            foreach (array_filter((array) $zones['data'], 'is_array') as $zone) {
                if ($this->zoneState($zone) !== 'active' && count($attention) < 5) {
                    $attention[] = ['id' => (int) ($zone['id'] ?? 0), 'name' => (string) ($zone['name'] ?? ''), 'state' => $this->zoneState($zone)];
                }
            }
            return ['data' => $summary, 'attention' => $attention];
        });
        // One of the two failed: show what there is, and ask again next time.
        $data = $overview['data'] ?? $this->accountSummary();

        return $this->clientView('tab_client_usage', 'overview', [
            'data'        => $data,
            'error'       => $data === null ? $this->t('client_usage.error') : null,
            'attention'   => $overview['attention'] ?? [],
            'nameservers' => $this->accountNameservers(),
        ]);
    }

    /** The account's use and limits, or null when they could not be read. */
    private function accountSummary(): ?array
    {
        return $this->cached('summary', function (): ?array {
            $resp = $this->dnsTab->api->getSubClientSummary($this->dnsTab->account);
            return $resp['ok'] && is_array($resp['data']) ? $resp['data'] : null;
        });
    }

    private function renderZones(): string
    {
        // PAGE-01: zones page at a fixed 50 (per_page is ignored); read every page.
        $resp  = $this->dnsTab->api->getAllPages('/api/v1/zones', ['sub_client_id' => $this->dnsTab->account]);
        $zones = [];
        foreach ($resp['ok'] ? $resp['data'] : [] as $zone) {
            if (is_array($zone)) {
                $zones[] = $zone + ['state' => $this->zoneState($zone)];
            }
        }

        // limits.zones 0 = the reseller's own plan decides, shown as a plain count.
        $limit = (int) ($this->accountSummary()['limits']['zones'] ?? 0);
        return $this->clientView('zones', 'zones', [
            'zones'      => $zones,
            'zone_limit' => $limit,
            'full'       => $limit > 0 && count($zones) >= $limit ? $this->t('dns.error_quota_exceeded', count($zones), $limit) : null,
            'error'      => $resp['ok'] ? null : $this->t('dns.flash_error_load_zones'),
        ]);
    }

    private function renderRecords(): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }
        $zoneId = (int) $zone['id'];

        // PAGE-01: records honour per_page (1-500); read every page, not the first 200.
        $resp    = $this->dnsTab->api->getAllPages("/api/v1/zones/{$zoneId}/records", ['per_page' => 500]);
        $records = [];
        $types   = [];
        $total   = 0;
        $editing = null;
        $editId  = (int) ($this->dnsTab->query['edit'] ?? 0);
        // RECORD-SEARCH-01 (3.3.0): PanelDNS has no search for records, and every page of them
        // is read anyway, so the list is narrowed here.
        $search  = ['q' => $this->queryText('q'), 'show' => strtoupper($this->queryText('show'))];
        foreach ($resp['ok'] ? $resp['data'] : [] as $record) {
            if (!is_array($record)) {
                continue;
            }
            $record['locked'] = $this->recordLock($record);
            $type             = strtoupper((string) ($record['type'] ?? ''));
            $types[$type]     = $type;
            $total++;
            if (($search['show'] === '' || $search['show'] === $type)
                && ($search['q'] === '' || mb_stripos(($record['name'] ?? '') . "\n" . ($record['content'] ?? ''), $search['q'], 0, 'UTF-8') !== false)) {
                $records[] = $record;
            }
            if ($editId > 0 && (int) ($record['id'] ?? 0) === $editId && $record['locked'] === null) {
                $editing = $record;
            }
        }

        return $this->clientView('records', 'records', [
            'zone'          => $zone,
            'records'       => $records,
            'error'         => $resp['ok'] ? null : $this->t('dns.flash_error_load_records'),
            'record_total'  => $total,
            'record_types'  => $types,
            'search'        => $search,
            'editing'       => $editing,
            'form'          => $this->recordForm($editing),
            // Open when there is something in it to see: a type that was chosen, a record to
            // change, a form that came back, or a zone that still needs its first record.
            'form_open'     => $editing !== null || $this->dnsTab->typed !== [] || $this->queryText('type') !== '' || ($resp['ok'] && $total === 0),
            'expiry'        => $this->zoneExpiry($zoneId),
            'nameservers'   => $this->zoneNameservers($zone),
            'allowed_types' => self::ALLOWED_RECORD_TYPES,
            'ttl_min'       => self::TTL_MIN,
            'ttl_max'       => self::TTL_MAX,
        ]);
    }

    /** NAMESERVERS-PAGE-01 (3.4.0): how to point a domain here, step by step, and its DNSSEC. */
    private function renderNameservers(): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }
        return $this->clientView('nameservers', 'nameservers', [
            'zone'        => $zone,
            'nameservers' => $this->zoneNameservers($zone),
            'dnssec'      => $this->fetchDnssecStatus((int) $zone['id']),
        ]);
    }

    /**
     * ZONE-NS-01 (3.3.0): the zone's own nameservers when PanelDNS gives them (an empty list =
     * not known yet); an older PanelDNS has no such key.
     *
     * @return string[]
     */
    private function zoneNameservers(array $zone): array
    {
        return is_array($zone['nameservers'] ?? null)
            ? array_values(array_filter($zone['nameservers'], 'is_string'))
            : $this->accountNameservers();
    }

    /**
     * DELETE-ASK-01 (3.4.0): the page that says what will be deleted, with the form that does
     * it. The question was a pop-up of the browser, which is not there without JavaScript.
     *
     * @param string $what zone-delete, record-delete or redirect-delete
     */
    private function renderDelete(string $what): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }

        $zoneId = (int) $zone['id'];
        $vars   = ['zone' => $zone, 'what' => $what, 'record' => null, 'redirect' => null];
        if ($what === 'record-delete') {
            $id     = (int) ($this->dnsTab->query['record'] ?? 0);
            $here   = ['pdns' => 'records', 'zone_id' => $zoneId];
            $record = $this->zoneRecord($zoneId, $id);
            if ($record === null) {
                return $this->failed($this->t('dns.flash_error_record_not_found'), $here);
            }
            $locked = $this->recordLock($record);
            if ($locked !== null) {
                return $this->failed($locked, $here);
            }
            $vars['record'] = ['id' => $id] + $record;
        }
        if ($what === 'redirect-delete') {
            $redirect = $this->redirectLimit() > 0 ? $this->zoneRedirect($zoneId, (int) ($this->dnsTab->query['redirect'] ?? 0)) : null;
            if ($redirect === null) {
                return $this->failed($this->t('dns.error_redirect_not_found'), ['pdns' => 'redirects', 'zone_id' => $zoneId]);
            }
            $vars['redirect'] = $redirect;
        }
        return $this->clientView('delete', $what === 'redirect-delete' ? 'redirects' : 'records', $vars);
    }

    /** One record of a zone, or null. */
    private function zoneRecord(int $zoneId, int $recordId): ?array
    {
        $resp = $recordId > 0 ? $this->dnsTab->api->get("/api/v1/zones/{$zoneId}/records/{$recordId}") : ['ok' => false];
        return !empty($resp['ok']) && is_array($resp['data'] ?? null) ? $resp['data'] : null;
    }

    /** SEC-OWN: one redirect, read again and in this zone, or null. A parked page is the reseller's own. */
    private function zoneRedirect(int $zoneId, int $id): ?array
    {
        $resp  = $id > 0 ? $this->dnsTab->api->get("/api/v1/url-redirects/{$id}") : ['ok' => false];
        $found = !empty($resp['ok']) && is_array($resp['data'] ?? null) ? $resp['data'] : [];
        return (int) ($found['zone_id'] ?? 0) === $zoneId && ($found['mode'] ?? '') === 'redirect' ? ['id' => $id] + $found : null;
    }

    /** One text value of the page's address, trimmed and at most 100 characters. */
    private function queryText(string $key): string
    {
        $value = $this->dnsTab->query[$key] ?? '';
        return is_scalar($value) ? trim(mb_substr((string) $value, 0, 100, 'UTF-8')) : '';
    }

    /**
     * RECORD-FORM-01 (3.3.0): what the record form shows: the type's own inputs, with what was
     * typed last time, else the record being edited, else a new record's start values.
     *
     * @return array{type: string, name: string, ttl: string, fields: list<array>}
     */
    private function recordForm(?array $editing): array
    {
        $typed  = $this->dnsTab->typed;
        $stored = strtoupper((string) ($editing['type'] ?? ''));
        $type   = strtoupper($this->queryText('type')) ?: $stored;
        $type   = in_array($type, self::ALLOWED_RECORD_TYPES, true) ? $type : ($stored ?: 'A');

        // A value that does not fit the type's inputs is edited as one field.
        $parts  = $editing !== null && $type === $stored ? $this->recordParts($type, (string) ($editing['content'] ?? '')) : [];
        $inputs = self::RECORD_FIELDS[$type];
        if ($parts === null || (isset($typed['content']) && isset(self::RECORD_LAYOUT[$type]))) {
            $inputs = array_intersect_key($inputs, ['priority' => '']) + ['content' => 'value'];
            $parts  = ['content' => (string) ($editing['content'] ?? '')];
        }
        if ($editing !== null && $type === $stored) {
            $parts['priority'] = (string) ($editing['priority'] ?? '');
        }

        $fields = [];
        foreach ($inputs as $name => $label) {
            $start    = $type === 'HTTPS' && $name === 'target' ? '.' : (self::RECORD_NUMBERS[$name] ?? '');
            $fields[] = [
                'name'    => $name,
                'label'   => $this->t('dns.field_' . $label),
                'value'   => (string) ($typed[$name] ?? $parts[$name] ?? $start),
                'choices' => self::RECORD_CHOICES[$name] ?? null,
                'max'     => isset(self::RECORD_NUMBERS[$name]) ? ($name === 'flags' ? 255 : 65535) : null,
                // The parts a record of the type can do without.
                'optional' => in_array($name, ['params', 'letters', 'service', 'regexp'], true) || ($name === 'priority' && $type !== 'MX'),
            ];
        }
        return [
            'type'   => $type,
            'name'   => (string) ($typed['name'] ?? $editing['name'] ?? '@'),
            'ttl'    => (string) ($typed['ttl'] ?? $editing['ttl'] ?? '3600'),
            'fields' => $fields,
        ];
    }

    /**
     * EXPIRY-01 (3.3.0): when the zone's domain registration and certificates expire, as
     * PanelDNS last saw them. Empty for an older PanelDNS, which does not have this.
     *
     * @return list<array{kind: string, host: string, status: string, date: string, days: ?int, soon: bool}>
     */
    private function zoneExpiry(int $zoneId): array
    {
        return $this->cached('expiry' . $zoneId, function () use ($zoneId): ?array {
            $resp = $this->dnsTab->api->get("/api/v1/zones/{$zoneId}/expiry");
            if (!$resp['ok'] || !is_array($resp['data'])) {
                return $resp['status'] === 404 ? [] : null;
            }

            $rows = [];
            foreach (array_slice(array_filter($resp['data'], 'is_array'), 0, 20) as $row) {
                if ((int) ($row['zone_id'] ?? 0) !== $zoneId || !in_array($row['kind'] ?? '', ['registration', 'certificate'], true)) {
                    continue;
                }
                $date   = substr((string) ($row['expires_at'] ?? ''), 0, 10);
                $days   = is_numeric($row['days_left'] ?? null) ? (int) $row['days_left'] : null;
                $status = (string) ($row['status'] ?? '');
                $rows[] = [
                    'kind'   => $row['kind'],
                    'host'   => (string) ($row['host'] ?? ''),
                    'status' => match (true) {
                        $status === 'mismatch'           => 'mismatch',
                        preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1 => $days !== null && $days < 0 ? 'expired' : 'date',
                        $status === 'pending'            => 'pending',
                        default                          => 'unknown',
                    },
                    'date'   => $date,
                    'days'   => $days,
                    'soon'   => $status === 'mismatch' || ($days !== null && $days <= self::EXPIRY_WARN_DAYS),
                ];
            }
            return $rows;
        }) ?? [];
    }

    /** The zone a page of its own is for, or the page to show instead. */
    private function pageZone(): array|string
    {
        $zone = $this->fetchOwnZone((int) ($this->dnsTab->query['zone_id'] ?? 0));
        if (!$zone) {
            $this->flash($this->dnsTab->id, 'error', $this->t('dns.flash_error_zone_not_found'));
            return $this->renderZones();
        }
        return $zone;
    }

    /** The parts of a zone's pages the package turns on: page => shown. */
    private function zoneExtras(): array
    {
        return array_keys(array_filter([
            'redirects' => $this->redirectLimit() > 0,
            'dmarc'     => $this->packageOption($this->dnsTab->package, 'dmarc_reports') === '1',
            'queries'   => $this->packageOption($this->dnsTab->package, 'query_totals') === '1',
        ]));
    }

    private function redirectLimit(): int
    {
        return (int) $this->packageOption($this->dnsTab->package, 'url_redirects', '0');
    }

    private function renderRedirects(): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }

        $list    = $this->redirectLimit() > 0 ? $this->zoneRedirects((int) $zone['id']) : null;
        $editing = null;
        foreach ($list ?? [] as $redirect) {
            if ((int) $redirect['id'] === (int) ($this->dnsTab->query['edit'] ?? 0) && ($redirect['mode'] ?? '') === 'redirect') {
                $editing = $redirect;
            }
        }
        return $this->clientView('redirects', 'redirects', [
            'zone'      => $zone,
            'redirects' => $list,
            'limit'     => $this->redirectLimit(),
            'editing'   => $editing,
            'codes'     => self::REDIRECT_CODES,
            'max_url'   => self::REDIRECT_TARGET_MAX,
        ]);
    }

    /**
     * REDIRECT-URL-01: the URL redirects of one zone, or null when they cannot be had (the
     * reseller's plan has none, or an older PanelDNS). The list is asked for by zone, and any
     * row of another zone is dropped.
     *
     * @return list<array>|null
     */
    private function zoneRedirects(int $zoneId): ?array
    {
        $resp = $this->dnsTab->api->getAllPages('/api/v1/url-redirects', ['zone_id' => $zoneId, 'per_page' => 100]);
        return $resp['ok']
            ? array_values(array_filter($resp['data'], static fn ($row) => isset($row['id']) && (int) ($row['zone_id'] ?? 0) === $zoneId))
            : null;
    }

    /**
     * DMARC-01 (3.3.0): what receiving mail servers reported about a zone's mail. PanelDNS
     * says which zone its answer is about; an answer that is not about this one is not shown.
     */
    private function renderDmarc(): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }

        $zoneId = (int) $zone['id'];
        $report = !in_array('dmarc', $this->zoneExtras(), true) ? null : $this->cached('dmarc' . $zoneId, function () use ($zoneId): ?array {
            $resp = $this->dnsTab->api->get('/api/v1/dmarc-reports/summary', [
                'zone_id' => $zoneId, 'from' => gmdate('Y-m-d', time() - 29 * 86400), 'to' => gmdate('Y-m-d'),
            ]);
            $data = $resp['ok'] ? $resp['data'] : null;
            if (!is_array($data) || (int) ($data['filters']['zone_id'] ?? 0) !== $zoneId) {
                return null;
            }

            $sources = [];
            foreach (array_slice(array_filter((array) ($data['top_sources'] ?? []), 'is_array'), 0, 10) as $source) {
                $sources[] = [
                    'name'     => (string) ($source['as_org'] ?? ''),
                    'ip'       => (string) ($source['ip'] ?? ''),
                    'messages' => (int) ($source['messages'] ?? 0),
                    'pass'     => (int) ($source['pass'] ?? 0),
                ];
            }
            $counts = [];
            foreach (['reports', 'messages', 'pass', 'fail'] as $key) {
                $counts[$key] = (int) ($data['totals'][$key] ?? 0);
            }
            foreach (['quarantine', 'reject'] as $key) {
                $counts[$key] = (int) ($data['dispositions'][$key] ?? 0);
            }
            return ['counts' => $counts, 'sources' => $sources];
        });

        return $this->clientView('dmarc', 'dmarc', ['zone' => $zone, 'report' => $report]);
    }

    /**
     * QUERY-TOTALS-01 (3.3.0): how many queries a zone got in a day, by answer and by type.
     * Counts only: visitors' addresses are never asked for, and the names asked for are left
     * out, since a name can hold an address.
     */
    private function renderQueries(): string
    {
        $zone = $this->pageZone();
        if (is_string($zone)) {
            return $zone;
        }

        $zoneId = (int) $zone['id'];
        $totals = !in_array('queries', $this->zoneExtras(), true) ? null : $this->cached('queries' . $zoneId, function () use ($zoneId): ?array {
            $resp = $this->dnsTab->api->get("/api/v1/zones/{$zoneId}/query-logs/summary", ['hours' => 24]);
            $data = $resp['ok'] ? $resp['data'] : null;
            if (!is_array($data) || !is_array($data['per_minute']['totals'] ?? null)) {
                return null;
            }

            $counts = [];
            foreach (['queries', 'nxdomain', 'servfail', 'refused'] as $key) {
                $counts[$key] = (int) ($data['per_minute']['totals'][$key] ?? 0);
            }
            $types = [];
            foreach (array_slice((array) ($data['top_types'] ?? []), 0, 10) as $row) {
                // A record type's name, and nothing else.
                if (is_array($row) && preg_match('/^[A-Z0-9-]{1,15}$/', (string) ($row['value'] ?? '')) === 1) {
                    $types[(string) $row['value']] = (int) ($row['count'] ?? 0);
                }
            }
            return ['hours' => (int) ($data['hours'] ?? 24), 'counts' => $counts, 'types' => $types];
        });

        return $this->clientView('queries', 'queries', ['zone' => $zone, 'totals' => $totals]);
    }

    private function renderZoneCreate(): string
    {
        // LIMIT-01 (3.4.0): no form when there is no room for another zone. The kept answer can
        // be minutes old, so "full" is asked again.
        if ($this->zoneLimitReached() !== null) {
            $this->forgetCached();
        }
        return $this->clientView('zone_create', 'zones', ['full' => $this->zoneLimitReached()]);
    }

    /** What to tell a customer who has used all their zones, or null while there is room. */
    private function zoneLimitReached(): ?string
    {
        // QUOTA-KEYS-01: limits.zones 0 = the reseller's own plan decides, which PanelDNS enforces.
        $summary = $this->accountSummary();
        $used    = (int) ($summary['usage']['zones']  ?? 0);
        $limit   = (int) ($summary['limits']['zones'] ?? 0);
        return $limit > 0 && $used >= $limit ? $this->t('dns.error_quota_exceeded', $used, $limit) : null;
    }

    private function renderZoneImport(): string
    {
        // PAGE-01: every page, so a zone after the 50th can be picked.
        $resp = $this->dnsTab->api->getAllPages('/api/v1/zones', ['sub_client_id' => $this->dnsTab->account]);

        return $this->clientView('zone_import', 'zone-import', [
            'zones'            => $resp['ok'] ? array_values(array_filter($resp['data'], 'is_array')) : [],
            'error'            => $resp['ok'] ? null : $this->t('dns.flash_error_load_zones'),
            'selected_zone_id' => (int) ($this->dnsTab->typed['zone_id'] ?? $this->dnsTab->query['zone_id'] ?? 0),
            'max_chars'        => self::IMPORT_MAX_CHARS,
        ]);
    }

    // -------------------------------------------------------------------------
    // Actions
    // -------------------------------------------------------------------------

    /** One trimmed form field. */
    private function field(string $key): string
    {
        $value = $this->dnsTab->form[$key] ?? '';
        return is_scalar($value) ? trim((string) $value) : '';
    }

    /**
     * REDIRECT-01 (3.3.0): after an action that worked, go to the page that shows the result.
     * When the page has already started, show it in place instead.
     */
    private function done(string $type, string $message, array $query): string
    {
        $this->csrfRotate($this->dnsTab->id);
        $this->flash($this->dnsTab->id, $type, $message);
        $this->redirect($this->dnsTab->url . '?' . http_build_query($query));

        $this->dnsTab->query = $query;
        return $this->renderPage();
    }

    /**
     * After an action that failed: the page again, with a message and what was typed.
     *
     * FIELD-ERROR-01 (3.4.0): `$field` is the input the message is about, if it is about one;
     * the message is then shown there too.
     */
    private function failed(string $message, array $query, string $field = ''): string
    {
        $this->flash($this->dnsTab->id, 'error', $message);
        $this->dnsTab->typed = array_filter($this->dnsTab->form, 'is_string');
        $this->dnsTab->wrong = $field !== '' ? [$field => $message] : [];
        $this->dnsTab->query = $query;
        return $this->renderPage();
    }

    /** Send the browser elsewhere and end the request. Protected so a test can see it. */
    protected function redirect(string $url): void
    {
        if (headers_sent()) {
            return;
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        header('Location: ' . $url);
        exit;
    }

    /** Send a text file and end the request. Protected so a test can see it. */
    protected function sendFile(string $filename, string $body): void
    {
        header('Content-Type: text/plain; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-cache, no-store, must-revalidate');
        echo $body;
        exit;
    }

    /**
     * PORTAL-LINK-01 (3.3.0): the sign-in link works once, for a minute, so it is made when
     * the button is pressed. It used to be made with the page and had expired by the time
     * most customers used it. `login_url` is used exactly as PanelDNS gives it: that is the
     * reseller's own portal address when they have one. Minted for the stored ID only
     * (SEC-SSO-02).
     *
     * PORTAL-ZONE-01 (3.3.0): the button next to a zone posts its `zone_id`, and the portal
     * opens on that zone. The zone is read from PanelDNS first and must be this account's.
     *
     * PORTAL-FIRST-01 (3.4.0): this is the main button now. When it does not work, the page
     * that says so offers Quick edit, which does the same work here in Blesta.
     */
    private function doOpenPortal(): string
    {
        $zone   = null;
        $zoneId = null;
        if (isset($this->dnsTab->form['zone_id'])) {
            $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
            if (!$zone) {
                return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
            }
            $zoneId = (int) $zone['id'];
        }

        $resp = $this->dnsTab->api->mintSsoToken($this->dnsTab->account, $zoneId);
        $url  = $resp['ok'] ? (string) ($resp['data']['login_url'] ?? '') : '';
        if (str_starts_with($url, 'https://')) {
            $this->redirect($url);
        }

        // SEC-SSO-03: PanelDNS refuses when the target is a platform admin.
        $refused = PanelDnsApi::isSsoRefusedPlatformAdmin($resp);
        if ($refused) {
            $this->log('tabClientUsage.sso', 'Sign-in refused by PanelDNS (sso_refused_platform_admin) for sub-client '
                . $this->dnsTab->account, 'output', false);
        }
        // The zone was moved or deleted between the check above and this call.
        if (($resp['reason'] ?? null) === 'zone_not_of_sub_client') {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }
        $this->flash($this->dnsTab->id, 'error', $this->t($refused ? 'client_usage.sso_refused' : 'client_usage.sso_unavailable'));
        return $this->clientView('portal_failed', 'overview', ['wanted' => $zone, 'again' => !$refused]);
    }

    /**
     * EXPORT-01: send a zone as a BIND file. Called from the GET dispatch.
     */
    private function doZoneExport(): string
    {
        // SEC-OWN: ownership check before exporting.
        $zone = $this->fetchOwnZone((int) ($this->dnsTab->query['zone_id'] ?? 0));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }

        // The endpoint answers text/plain, so the body is read as it came.
        $resp = $this->dnsTab->api->get('/api/v1/zones/' . (int) $zone['id'] . '/export');
        $body = (string) ($resp['raw_body'] ?? '');
        if ($resp['status'] < 200 || $resp['status'] >= 300 || trim($body) === '') {
            return $this->failed($this->t('dns.flash_error_export_failed'), ['pdns' => 'zones']);
        }

        $this->sendFile(
            preg_replace('/[^a-z0-9._-]/i', '_', (string) ($zone['name'] ?? 'zone')) . '.zone',
            // WHITE-LABEL-01: an older PanelDNS names itself in a comment line of the file.
            (string) preg_replace('/^;[^\r\n]*PanelDNS[^\r\n]*(\r\n|\n|\r|\z)/mi', '', $body)
        );
        return '';
    }

    private function doZoneCreate(): string
    {
        $here = ['pdns' => 'zone-create'];
        $name = $this->field('zone_name');

        $nameError = $this->validateZoneName($name);
        if ($nameError !== null) {
            return $this->failed($nameError, $here, 'zone_name');
        }

        // QUOTA-01: say "limit reached" before asking. Fresh: every action starts by forgetting
        // the kept answers.
        $full = $this->zoneLimitReached();
        if ($full !== null) {
            return $this->failed($full, $here);
        }

        $made = $this->createZone($this->dnsTab->api, $this->dnsTab->account, $this->dnsTab->package, $this->dnsTab->id, $name);
        if (!$made['resp']['ok']) {
            return $this->failed($this->customerError($made['resp'], 'dns.flash_error_zone_create_failed'), $here);
        }

        $next = $made['id'] > 0 ? ['pdns' => 'records', 'zone_id' => $made['id']] : ['pdns' => 'zones'];
        return $made['result'] === 'created'
            ? $this->done('success', $this->t('dns.flash_zone_created', $name), $next)
            : $this->done('warning', $this->t('dns.flash_zone_created_' . $made['result'], $name), $next);
    }

    /**
     * Create a zone for an account and give it the package's default records.
     *
     * ZONE-SERVER-01 (3.3.0): without a server of its own the zone goes on the default DNS
     * server set in PanelDNS. The package can name another one.
     *
     * @return array{resp: array, id: int, result: string} result: 'created', 'partly' (some of
     *         its standard records are missing) or 'not_live' (on no DNS server)
     */
    private function createZone(PanelDnsApi $api, int $account, $package, int $serviceId, string $name): array
    {
        $payload  = ['name' => $name, 'sub_client_id' => $account];
        $serverId = (int) $this->packageOption($package, 'dns_server_id');
        if ($serverId > 0) {
            $payload['provider_id'] = $serverId;
        }

        $resp = $api->post('/api/v1/zones', $payload);
        if (!$resp['ok']) {
            return ['resp' => $resp, 'id' => 0, 'result' => 'failed'];
        }

        $zoneId   = (int) ($resp['data']['id'] ?? 0);
        $complete = $this->addDefaultRecords($api, $package, $serviceId, $zoneId, $name) && $resp['warnings'] === [];
        $result   = $complete ? 'created' : 'partly';

        if ($this->zoneState((array) $resp['data']) === 'not_live') {
            // Saved, but on no DNS server: nothing answers for it until staff act.
            $this->log('zone_create', 'Zone ' . $name . ' of service #' . $serviceId
                . ' was created on no DNS server, so it is not live. Set a default DNS server in PanelDNS'
                . ' (or a DNS server ID on the package) and move the zone to it.', 'output', false);
            $result = 'not_live';
        }
        return ['resp' => $resp, 'id' => $zoneId, 'result' => $result];
    }

    /**
     * DEFAULT-RECORDS-01 (3.3.0): add the package's default records to a new zone. A record
     * that is refused is logged for staff and the zone stays as it is. True when all are there.
     */
    private function addDefaultRecords(PanelDnsApi $api, $package, int $serviceId, int $zoneId, string $zoneName): bool
    {
        $wanted = $this->parseDefaultRecords($this->packageOption($package, 'default_records'), $zoneName);
        if ($zoneId <= 0 || ($wanted['records'] === [] && $wanted['error'] === null)) {
            return true;
        }

        $problems = $wanted['error'] !== null ? [$wanted['error']] : [];
        foreach ($wanted['records'] as $record) {
            $resp = $api->post("/api/v1/zones/{$zoneId}/records", $this->recordPayload($record));
            // One that PanelDNS put there itself (a zone template) is not missing.
            if (($resp['ok'] && $resp['status'] !== 202) || $resp['reason'] === 'duplicate_record') {
                continue;
            }
            $problems[] = $record['name'] . ' ' . $record['type'] . ': ' . ($resp['status'] === 202
                ? 'waits for your approval in PanelDNS' : 'HTTP ' . (int) $resp['status'] . ' ' . (string) ($resp['error'] ?? ''));
            if ($resp['status'] === 0 || $resp['status'] === 429) {
                $problems[] = 'the rest were not tried';
                break;
            }
        }

        if ($problems !== []) {
            $this->log('default_records', 'Zone ' . $zoneName . ' of service #' . $serviceId . ' was created without some of its default records: '
                . implode('; ', $problems), 'output', false);
        }
        return $problems === [];
    }

    /**
     * DEFAULT-RECORDS-01: a package's default records, one to a line: NAME TYPE VALUE, such as
     * `www CNAME @`. The value of an MX or SRV record starts with its priority. `{domain}` is
     * the zone's name. Each is checked as a record typed by a customer is.
     *
     * @return array{records: list<array<string, string>>, error: ?string}
     */
    private function parseDefaultRecords(string $text, string $zoneName): array
    {
        $records = [];
        foreach (preg_split('/\R/', $text) ?: [] as $i => $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            if (count($records) >= self::DEFAULT_RECORDS_MAX) {
                return ['records' => $records, 'error' => $this->t('!error.default_records.too_many', self::DEFAULT_RECORDS_MAX)];
            }

            $parts    = preg_split('/\s+/', $line, 3) ?: [];
            $type     = strtoupper($parts[1] ?? '');
            $content  = str_replace('{domain}', $zoneName, $parts[2] ?? '');
            $priority = '';
            if (in_array($type, ['MX', 'SRV'], true) && preg_match('/^(\d+)\s+(\S.*)$/', $content, $m) === 1) {
                [, $priority, $content] = $m;
            }

            $record  = $this->completeRecord(['name' => $parts[0], 'type' => $type, 'content' => $content, 'ttl' => '', 'priority' => $priority], $zoneName);
            $problem = $this->recordProblem($record);
            if ($problem !== null) {
                return ['records' => $records, 'error' => $this->t('!error.default_records.line', $i + 1, $problem[1])];
            }
            $records[] = $record;
        }
        return ['records' => $records, 'error' => null];
    }

    private function doZoneDelete(): string
    {
        $zones = ['pdns' => 'zones'];
        $zone  = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), $zones);
        }

        $resp = $this->dnsTab->api->delete('/api/v1/zones/' . (int) $zone['id']);
        if (!$resp['ok']) {
            return $this->failed($this->customerError($resp, 'dns.flash_error_zone_delete_failed'), $zones);
        }
        // DELETE-WARN-01: deleted, but its DNS server refused; PanelDNS retries nightly. The
        // module log has the reason.
        return !empty($resp['warning'])
            ? $this->done('warning', $this->t('dns.flash_zone_deleted_pending'), $zones)
            : $this->done('success', $this->t('dns.flash_zone_deleted'), $zones);
    }

    private function doZoneImport(): string
    {
        $here = ['pdns' => 'zone-import'];
        $text = $this->field('bind_text');

        // SEC-H9: ownership check BEFORE size cap.
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.error_zone_id_required'), $here, 'zone_id');
        }
        if ($text === '') {
            return $this->failed($this->t('dns.error_bind_text_required'), $here, 'bind_text');
        }
        // SEC-M03 / IMPORT-API-01: PanelDNS counts characters. Refuse a longer file here with
        // a clear message instead of sending it for a 422.
        if (mb_strlen($text, 'UTF-8') > self::IMPORT_MAX_CHARS) {
            return $this->failed($this->t('dns.error_bind_text_too_large', number_format(self::IMPORT_MAX_CHARS)), $here, 'bind_text');
        }
        // IMPORT-ASK-01 (3.4.0): an import can replace the records a zone has now. The form
        // says so, and nothing is sent until the customer has ticked that they know.
        if ($this->field('import_confirm') !== '1') {
            return $this->failed($this->t('dns.error_import_confirm'), $here, 'import_confirm');
        }

        // IMPORT-API-01: the field is `zone_file`.
        $resp = $this->dnsTab->api->post('/api/v1/zones/' . (int) $zone['id'] . '/import', ['zone_file' => $text]);
        return $resp['ok']
            ? $this->recordDone($resp, 'dns.flash_zone_imported', (int) $zone['id'])
            : $this->failed($this->customerError($resp, 'dns.flash_error_import_failed'), $here);
    }

    /**
     * APPROVAL-202-01 (3.3.0): when changes need the reseller's approval, PanelDNS answers 202
     * and has changed nothing yet. That used to read "Record added".
     */
    private function recordDone(array $resp, string $successKey, int $zoneId): string
    {
        $next = ['pdns' => 'records', 'zone_id' => $zoneId];
        return $resp['status'] === 202
            ? $this->done('warning', $this->t('dns.flash_pending_approval'), $next)
            : $this->done('success', $this->t($successKey), $next);
    }

    private function doRecordCreate(): string
    {
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }
        $here = ['pdns' => 'records', 'zone_id' => (int) $zone['id']];

        $record  = $this->postedRecord((string) ($zone['name'] ?? ''));
        $here   += ['type' => $record['type']];
        $problem = $this->recordProblem($record);
        if ($problem !== null) {
            return $this->failed($problem[1], $here, $problem[0]);
        }

        $resp = $this->dnsTab->api->post('/api/v1/zones/' . (int) $zone['id'] . '/records', $this->recordPayload($record));
        return $resp['ok']
            ? $this->recordDone($resp, 'dns.flash_record_added', (int) $zone['id'])
            : $this->failed($this->recordError($resp, 'dns.flash_error_record_add_failed', $record['type']), $here);
    }

    private function doRecordUpdate(): string
    {
        $target = $this->ownRecord();
        if (is_string($target)) {
            return $target;
        }
        [$zoneId, $recordId, $zoneName] = $target;

        $record  = $this->postedRecord($zoneName);
        $here    = ['pdns' => 'records', 'zone_id' => $zoneId, 'edit' => $recordId, 'type' => $record['type']];
        $problem = $this->recordProblem($record);
        if ($problem !== null) {
            return $this->failed($problem[1], $here, $problem[0]);
        }

        $resp = $this->dnsTab->api->patch("/api/v1/zones/{$zoneId}/records/{$recordId}", $this->recordPayload($record));
        return $resp['ok']
            ? $this->recordDone($resp, 'dns.flash_record_updated', $zoneId)
            : $this->failed($this->recordError($resp, 'dns.flash_error_record_update_failed', $record['type']), $here);
    }

    private function doRecordDelete(): string
    {
        $target = $this->ownRecord();
        if (is_string($target)) {
            return $target;
        }
        [$zoneId, $recordId] = $target;

        $resp = $this->dnsTab->api->delete("/api/v1/zones/{$zoneId}/records/{$recordId}");
        return $resp['ok']
            ? $this->recordDone($resp, 'dns.flash_record_deleted', $zoneId)
            : $this->failed($this->customerError($resp, 'dns.flash_error_record_delete_failed'),
                ['pdns' => 'records', 'zone_id' => $zoneId]);
    }

    /**
     * The zone and record a change is for, or the page to show when it may not be made.
     * FIX-H3: the record must be in a zone of this account. RECORD-LOCK-01: and one the
     * customer may change; the page hides those buttons, this refuses a hand-made request.
     *
     * @return array{int, int, string}|string the zone's ID, the record's and the zone's name
     */
    private function ownRecord(): array|string
    {
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }

        $zoneId   = (int) $zone['id'];
        $recordId = (int) $this->field('record_id');
        $here     = ['pdns' => 'records', 'zone_id' => $zoneId];
        $record   = $this->zoneRecord($zoneId, $recordId);
        if ($record === null) {
            return $this->failed($this->t('dns.flash_error_record_not_found'), $here);
        }

        $locked = $this->recordLock($record);
        return $locked === null ? [$zoneId, $recordId, (string) ($zone['name'] ?? '')] : $this->failed($locked, $here);
    }

    /**
     * RECORD-LOCK-01 (3.3.0): why the customer cannot change this record, or null when they
     * can. A type the editor does not offer was shown with an Edit button that turned it into
     * an A record.
     */
    private function recordLock(array $record): ?string
    {
        if (strtoupper((string) ($record['type'] ?? '')) === 'SOA') {
            return $this->t('dns.record_locked_soa');
        }
        if (!empty($record['is_protected']) || !empty($record['read_only'])) {
            return $this->t('dns.record_locked_protected');
        }
        if (!in_array(strtoupper((string) ($record['type'] ?? '')), self::ALLOWED_RECORD_TYPES, true)) {
            return $this->t('dns.record_locked_type');
        }
        return null;
    }

    /**
     * DNSSEC-01: turn DNSSEC signing on or off for a zone (`enable` = 1 or 0).
     */
    private function doDnssecToggle(): string
    {
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }

        $enable = $this->field('enable') === '1';
        $here   = ['pdns' => 'nameservers', 'zone_id' => (int) $zone['id']];
        $resp   = $this->dnsTab->api->post('/api/v1/zones/' . (int) $zone['id'] . '/dnssec', ['enable' => $enable]);
        if (!$resp['ok']) {
            return $this->failed($this->customerError($resp, $enable
                ? 'dns.flash_error_dnssec_enable_failed' : 'dns.flash_error_dnssec_disable_failed'), $here);
        }

        // DNSSEC-PENDING-01: PanelDNS can keep signing until the DS record has gone from the
        // registry. The zone is then still signed, so "disabled" would be wrong.
        if (!$enable && !empty($resp['data']['disable_pending'])) {
            return $this->done('warning', $this->t('dns.flash_dnssec_disable_pending'), $here);
        }
        return $this->done('success', $this->t($enable ? 'dns.flash_dnssec_enabled' : 'dns.flash_dnssec_disabled'), $here);
    }

    /**
     * DNSSEC-CHECK-01 (3.3.0): ask the registry which DS records it has for the zone.
     * PanelDNS allows six of these a minute.
     */
    private function doDnssecCheck(): string
    {
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }

        $here = ['pdns' => 'nameservers', 'zone_id' => (int) $zone['id']];
        $resp = $this->dnsTab->api->post('/api/v1/zones/' . (int) $zone['id'] . '/dnssec/parent-check');
        if (!$resp['ok']) {
            return $this->failed($this->customerError($resp, 'dns.flash_error_dnssec_check_failed'), $here);
        }

        $going  = !empty($resp['data']['disable_pending']);
        $status = (string) ($resp['data']['cds']['parent_ds']['status'] ?? '');
        [$type, $key] = match ($status) {
            'matches'  => $going ? ['warning', 'still_there'] : ['success', 'matches'],
            'mismatch' => $going ? ['warning', 'still_there'] : ['warning', 'mismatch'],
            'no_ds'    => $going ? ['success', 'gone'] : ['warning', 'no_ds'],
            default    => ['warning', 'unknown'],
        };
        return $this->done($type, $this->t('dns.dnssec_check_' . $key), $here);
    }

    // -------------------------------------------------------------------------
    // URL redirects (REDIRECT-URL-01, 3.3.0)
    // -------------------------------------------------------------------------

    /**
     * The customer's zone a redirect form is for, or the page to show instead. The package
     * has to offer redirects: the page hides the form, this refuses a hand-made request.
     */
    private function redirectZone(): array|string
    {
        $zone = $this->fetchOwnZone((int) $this->field('zone_id'));
        if (!$zone) {
            return $this->failed($this->t('dns.flash_error_zone_not_found'), ['pdns' => 'zones']);
        }
        return $this->redirectLimit() > 0
            ? $zone
            : $this->failed($this->t('dns.redirects_unavailable'), ['pdns' => 'records', 'zone_id' => (int) $zone['id']]);
    }

    private function doRedirectCreate(): string
    {
        $zone = $this->redirectZone();
        if (is_string($zone)) {
            return $zone;
        }
        $zoneId   = (int) $zone['id'];
        $zoneName = strtolower(rtrim((string) ($zone['name'] ?? ''), '.'));
        $here     = ['pdns' => 'redirects', 'zone_id' => $zoneId];

        $host = strtolower(rtrim($this->field('host'), '.'));
        if ($host === '' || $host === '@') {
            $host = $zoneName;
        } elseif ($host !== $zoneName && !str_ends_with($host, '.' . $zoneName)) {
            $host .= '.' . $zoneName;
        }
        if ($zoneName === '' || strlen($host) > 253
            || preg_match('/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$/', $host) !== 1) {
            return $this->failed($this->t('dns.error_redirect_host'), $here, 'host');
        }
        $problem = $this->redirectTargetProblem($host);
        if ($problem !== null) {
            return $this->failed($problem[1], $here, $problem[0]);
        }

        $existing = $this->zoneRedirects($zoneId);
        if ($existing === null) {
            return $this->failed($this->t('dns.redirects_unavailable'), $here);
        }
        if (count($existing) >= $this->redirectLimit()) {
            return $this->failed($this->t('dns.error_redirect_limit', $this->redirectLimit()), $here);
        }
        if (!$this->isInNoOtherZone($host, $zoneName)) {
            return $this->failed($this->t('dns.error_redirect_not_here'), $here, 'host');
        }

        $resp = $this->dnsTab->api->post('/api/v1/url-redirects', $this->redirectPayload() + [
            'hostname' => $host, 'mode' => 'redirect', 'enabled' => true, 'manage_records' => true,
        ]);
        if (!$resp['ok']) {
            return $this->failed($this->customerError($resp, 'dns.flash_error_redirect_add_failed'), $here);
        }
        if ((int) ($resp['data']['zone_id'] ?? 0) !== $zoneId) {
            // PanelDNS put it in another zone after all: it does not stay there.
            $made = (int) ($resp['data']['id'] ?? 0);
            $gone = $made > 0 && $this->dnsTab->api->delete("/api/v1/url-redirects/{$made}")['ok'];
            $this->log('redirect_create', "Redirect {$made} for {$host} was made outside zone {$zoneId} and "
                . ($gone ? 'deleted again.' : 'could not be deleted: delete it in PanelDNS.'), 'output', false);
            return $this->failed($this->t('dns.error_redirect_not_here'), $here);
        }
        return $this->redirectDone($resp, 'dns.flash_redirect_added', $here);
    }

    private function doRedirectUpdate(): string
    {
        $target = $this->ownRedirect();
        if (is_string($target)) {
            return $target;
        }
        [$zoneId, $redirect] = $target;

        $id      = (int) $redirect['id'];
        $here    = ['pdns' => 'redirects', 'zone_id' => $zoneId, 'edit' => $id];
        $problem = $this->redirectTargetProblem((string) ($redirect['hostname'] ?? ''));
        if ($problem !== null) {
            return $this->failed($problem[1], $here, $problem[0]);
        }

        $resp = $this->dnsTab->api->patch("/api/v1/url-redirects/{$id}", $this->redirectPayload() + ['enabled' => $this->field('enabled') === '1']);
        return $resp['ok']
            ? $this->redirectDone($resp, 'dns.flash_redirect_updated', ['pdns' => 'redirects', 'zone_id' => $zoneId])
            : $this->failed($this->customerError($resp, 'dns.flash_error_redirect_update_failed'), $here);
    }

    private function doRedirectDelete(): string
    {
        $target = $this->ownRedirect();
        if (is_string($target)) {
            return $target;
        }
        [$zoneId, $redirect] = $target;

        $here = ['pdns' => 'redirects', 'zone_id' => $zoneId];
        $resp = $this->dnsTab->api->delete('/api/v1/url-redirects/' . (int) $redirect['id']);
        return $resp['ok']
            ? $this->redirectDone($resp, 'dns.flash_redirect_deleted', $here)
            : $this->failed($this->customerError($resp, 'dns.flash_error_redirect_delete_failed'), $here);
    }

    /**
     * SEC-OWN: the redirect a change is for, read again and in the customer's zone, or the
     * page to show instead. A parked page is the reseller's own and is left alone.
     *
     * @return array{int, array}|string
     */
    private function ownRedirect(): array|string
    {
        $zone = $this->redirectZone();
        if (is_string($zone)) {
            return $zone;
        }

        $zoneId   = (int) $zone['id'];
        $redirect = $this->zoneRedirect($zoneId, (int) $this->field('redirect_id'));

        return $redirect !== null
            ? [$zoneId, $redirect]
            : $this->failed($this->t('dns.error_redirect_not_found'), ['pdns' => 'redirects', 'zone_id' => $zoneId]);
    }

    /**
     * PanelDNS gives a redirect to the longest of the reseller's zones that holds its name,
     * which can be another customer's. So there may be no zone between the name and this one.
     */
    private function isInNoOtherZone(string $host, string $zoneName): bool
    {
        $between = [];
        for ($name = $host; $name !== $zoneName; $name = substr($name, strpos($name, '.') + 1)) {
            $between[] = $name;
        }
        if (count($between) > 5) {
            return false;
        }
        foreach ($between as $name) {
            $resp = $this->dnsTab->api->get('/api/v1/zones', ['name' => $name]);
            if (!$resp['ok'] || !is_array($resp['data'])) {
                return false;
            }
            foreach ($resp['data'] as $zone) {
                if (strtolower(rtrim((string) ($zone['name'] ?? ''), '.')) === $name) {
                    return false;
                }
            }
        }
        return true;
    }

    /** @return array{string, string}|null the input that is wrong and what to say, or null */
    private function redirectTargetProblem(string $host): ?array
    {
        $url   = $this->field('target_url');
        $parts = strlen($url) <= self::REDIRECT_TARGET_MAX && preg_match('/[\s\\\\\x00-\x1F\x7F]/', $url) !== 1 ? parse_url($url) : false;
        if (!is_array($parts) || !in_array(strtolower((string) ($parts['scheme'] ?? '')), ['http', 'https'], true)
            || ($parts['host'] ?? '') === '' || isset($parts['user']) || isset($parts['pass'])) {
            return ['target_url', $this->t('dns.error_redirect_target', self::REDIRECT_TARGET_MAX)];
        }
        if (strcasecmp(rtrim($parts['host'], '.'), $host) === 0) {
            return ['target_url', $this->t('dns.error_redirect_loop')];
        }
        return in_array($this->field('status_code'), self::REDIRECT_CODES, true) ? null : ['status_code', $this->t('dns.error_redirect_code')];
    }

    private function redirectPayload(): array
    {
        return [
            'target_url'  => $this->field('target_url'),
            'status_code' => (int) $this->field('status_code'),
            'keep_path'   => $this->field('keep_path') === '1',
            'keep_query'  => $this->field('keep_query') === '1',
        ];
    }

    /** A warning means the redirect is saved but its DNS records are not; the log has it. */
    private function redirectDone(array $resp, string $successKey, array $here): string
    {
        return $resp['warnings'] === []
            ? $this->done('success', $this->t($successKey), $here)
            : $this->done('warning', $this->t('dns.flash_redirect_records'), $here);
    }

    /**
     * DOMAIN-ZONE-01 (3.3.0): create the zone of a domain the customer has just registered.
     * Called by the companion plugin (plugins/paneldns_domains), which has checked that the
     * domain is an active service of the same client. Does nothing unless the package says so.
     * A failure is logged and nothing else: the domain's own order is never affected.
     *
     * @return string created, partly, not_live, failed or off
     */
    public function addZoneForDomain($package, $service, string $domain): string
    {
        $account = $this->getSubClientId($service);
        $row     = $this->getModuleRow((int) ($service->module_row_id ?? 0));
        if ($this->packageOption($package, 'domain_zones') !== '1' || ($service->status ?? '') !== 'active' || !$account || !$row) {
            return 'off';
        }

        $domain = strtolower(rtrim(trim($domain), '.'));
        if ($this->validateZoneName($domain) !== null || !str_contains($domain, '.')) {
            $this->log('domain_zone', 'No zone for the new domain of client #' . (int) ($service->client_id ?? 0) . ': its name is not one PanelDNS takes.', 'output', false);
            return 'failed';
        }

        // PanelDNS holds the customer to the limits, and refuses a name that is already there.
        $made = $this->createZone($this->makeApiFromRow($row), $account, $package, (int) $service->id, $domain);
        $this->log('domain_zone', 'Zone ' . $domain . ' for service #' . (int) $service->id . ': '
            . ($made['resp']['ok'] ? $made['result'] : 'HTTP ' . (int) $made['resp']['status'] . ' ' . (string) ($made['resp']['error'] ?? '')),
            'output', $made['resp']['ok']);
        return $made['result'];
    }

    // =========================================================================
    // Admin area tab — account detail, zones, linking
    // =========================================================================

    public function getAdminTabs($package): array
    {
        // ADMIN-TAB-01 (3.4.0): the staff area prints this value as the tab's name, so it is text.
        // An array, as the client area takes, read "Array".
        return ['tabAdminActions' => $this->t('tab_admin_actions')];
    }

    /**
     * Renders the admin service detail tab: notices, the account, its first page of zones, and
     * "Link existing sub-client" for a service without one (see linkExistingSubClient()).
     */
    public function tabAdminActions($package, $service, ?array $get = null, ?array $post = null, ?array $files = null): string
    {
        $post = $post ?? $_POST;
        $id   = $this->getSubClientId($service);
        $link = ['error' => null, 'id' => null, 'email' => null];

        // SEC-LINK-03: explicit, per-service admin action. Only offered while the
        // service has no stored sub-client ID, so it can never re-point a linked one.
        if (!$id && ($post['pdns_admin_action'] ?? '') === 'link_existing') {
            $link = $this->linkExistingSubClient($service, $post);
            $id   = $link['id'];
        }

        $row    = $this->getModuleRow();
        $zoneId = (int) (($get ?? $_GET)['pdns_zone'] ?? 0);
        if ($id && $row && $zoneId > 0) {
            return $this->renderRecordNotes($this->makeApiFromRow($row), $service, $id, $zoneId, $get ?? $_GET, $post);
        }

        $vars = [
            'tab_url'         => $this->adminTabUrl($service),
            'sub_client_id'   => $id,
            'link_error'      => $link['error'],
            'link_email'      => $link['email'],
            'typed_id'        => $link['error'] !== null && is_scalar($post['link_sub_client_id'] ?? '')
                ? (string) ($post['link_sub_client_id'] ?? '') : '',
            'notices'         => $row ? $this->serverNotices($row) : [$this->t('!error.module_row.missing')],
            'no_welcome'      => $this->hasNoWelcomeEmail($package),
            'data'            => null,
            'error'           => null,
            'zones'           => [],
            'zones_total'     => 0,
            'zones_error'     => null,
            'panel_url'       => null,
            'not_live'        => 0,
            // DRIFT-404-01: the date the status check last could not find the sub-client, or ''.
            'drift_not_found' => (string) $this->getServiceField($service, self::NOT_FOUND_FIELD),
            'deadline'        => (string) $this->getServiceField($service, 'grace_period_deadline'),
        ];

        if ($id && $row) {
            $api  = $this->makeApiFromRow($row);
            $resp = $api->getSubClientSummary($id);
            if ($resp['ok'] && is_array($resp['data'])) {
                $vars['data'] = $resp['data'];
            } else {
                $vars['error'] = $this->staffError($resp, 'admin_actions.error');
            }

            // ADMIN-PAGE-01: the first page of zones (a fixed 50); meta.total says how many
            // there are.
            $resp = $api->get('/api/v1/zones', ['sub_client_id' => $id]);
            if ($resp['ok'] && is_array($resp['data'])) {
                foreach (array_filter($resp['data'], 'is_array') as $zone) {
                    $zone['state']    = $this->zoneState($zone);
                    $vars['zones'][]  = $zone;
                    $vars['not_live'] += $zone['state'] === 'not_live' ? 1 : 0;
                }
                $vars['zones_total'] = (int) ($resp['meta']['total'] ?? count($vars['zones']));
            } else {
                $vars['zones_error'] = $this->staffError($resp, 'admin_actions.zones_error');
            }

            // SEC-SSO-01: only ever link to an https:// address. PANEL-LINK-01 (3.3.0): the
            // reseller's own pages are /clients/{id} and /zones/{id}; the links went to
            // PanelDNS's operator area, which a reseller cannot open.
            $baseUrl           = rtrim((string) ($row->meta->base_url ?? ''), '/');
            $vars['panel_url'] = str_starts_with($baseUrl, 'https://') ? $baseUrl : null;
        }

        $view = $this->moduleView('tab_admin_actions');
        foreach ($vars as $key => $value) {
            $view->set($key, $value);
        }
        return $this->dressed($view->fetch(), 'dnsm-staff');
    }

    /** https://github.com/blesta/module-pterodactyl (tab_actions.pdt) */
    private function adminTabUrl($service): string
    {
        return $this->base_uri . 'clients/servicetab/' . (int) ($service->client_id ?? 0) . '/' . (int) ($service->id ?? 0) . '/tabAdminActions/';
    }

    /**
     * RECORD-NOTE-01 (3.3.0): a zone's records with the comment each has in PanelDNS, for
     * staff to read and change. PanelDNS does not say who a comment is meant for, so the
     * client area here never shows one.
     */
    private function renderRecordNotes(PanelDnsApi $api, $service, int $account, int $zoneId, array $get, array $post): string
    {
        $vars = ['tab_url' => $this->adminTabUrl($service), 'zone' => null, 'records' => [], 'editing' => null,
                 'has_notes' => false, 'error' => null, 'saved' => false, 'typed' => null, 'note_max' => self::NOTE_MAX];

        $zone = $this->ownZone($api, $account, $zoneId);
        if (!$zone) {
            $vars['error'] = $this->t('admin_actions.notes_no_zone');
        } else {
            $vars['zone'] = $zone;
            if (($post['pdns_admin_action'] ?? '') === 'save_note') {
                $vars['typed'] = is_scalar($post['note'] ?? null) ? trim((string) $post['note']) : '';
                $vars['error'] = $this->saveRecordNote($api, $zoneId, (int) ($post['record_id'] ?? 0), $vars['typed']);
                $vars['saved'] = $vars['error'] === null;
            }

            $resp = $api->getAllPages("/api/v1/zones/{$zoneId}/records", ['per_page' => 500]);
            if (!$resp['ok']) {
                $vars['error'] = $this->staffError($resp, 'admin_actions.notes_load_error');
            }
            $editId = $vars['saved'] ? 0 : (int) ($get['edit'] ?? $post['record_id'] ?? 0);
            foreach ($resp['data'] as $record) {
                // An older PanelDNS has no comments.
                $vars['has_notes'] = $vars['has_notes'] || array_key_exists('comment', $record);
                $vars['records'][] = $record;
                if ($editId > 0 && (int) ($record['id'] ?? 0) === $editId && array_key_exists('comment', $record)) {
                    $vars['editing'] = $record;
                }
            }
        }

        $view = $this->moduleView('admin_record_notes');
        foreach ($vars as $key => $value) {
            $view->set($key, $value);
        }
        return $this->dressed($view->fetch(), 'dnsm-staff');
    }

    /** Null when the note was saved, else why not. */
    private function saveRecordNote(PanelDnsApi $api, int $zoneId, int $recordId, string $note): ?string
    {
        if (mb_strlen($note, 'UTF-8') > self::NOTE_MAX || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $note) === 1) {
            return $this->t('admin_actions.notes_too_long', self::NOTE_MAX);
        }
        $resp = $recordId > 0 ? $api->get("/api/v1/zones/{$zoneId}/records/{$recordId}") : ['ok' => false];
        if (empty($resp['ok']) || !is_array($resp['data'] ?? null) || !array_key_exists('comment', $resp['data'])) {
            return $this->t('admin_actions.notes_no_record');
        }
        // The comment alone: nothing about the record itself is sent.
        $resp = $api->patch("/api/v1/zones/{$zoneId}/records/{$recordId}", ['comment' => $note !== '' ? $note : null]);
        return $resp['ok'] ? null : $this->staffError($resp, 'admin_actions.notes_save_error');
    }

    /**
     * WELCOME-01: true when the package has no welcome email text, so its customers hear
     * nothing about their DNS account. `email_content` is a list of {lang, text, html}
     * (Packages::get()); false when Blesta gives none at all.
     */
    private function hasNoWelcomeEmail($package): bool
    {
        $content = $package->email_content ?? null;
        if (!is_array($content)) {
            return false;
        }
        foreach ($content as $email) {
            $email = (array) $email;
            if (trim(strip_tags((string) ($email['html'] ?? ''))) !== '' || trim((string) ($email['text'] ?? '')) !== '') {
                return false;
            }
        }
        return true;
    }

    /** Service details in the client area. WHITE-LABEL-01: nothing about PanelDNS or its IDs. */
    public function getClientServiceInfo($service, $package): string
    {
        return $this->renderServiceInfo([
            'service_fields.sub_client_email' => (string) $this->getServiceField($service, 'sub_client_email'),
        ]);
    }

    public function getAdminServiceInfo($service, $package): string
    {
        $limits = $this->packageLimits($package, $this->storedExtras($service));
        return $this->renderServiceInfo([
            'service_fields.sub_client_email'      => (string) $this->getServiceField($service, 'sub_client_email'),
            'service_fields.sub_client_id'         => (string) ($this->getSubClientId($service) ?? ''),
            'package_fields.zone_limit'            => $limits['zone_limit'] ? (string) $limits['zone_limit'] : $this->t('limit_plan'),
            'package_fields.max_records'           => $limits['max_records'] ? (string) $limits['max_records'] : $this->t('limit_plan'),
            'service_fields.grace_period_deadline' => (string) $this->getServiceField($service, 'grace_period_deadline'),
        ]);
    }

    /** @param array<string, string> $rows language key => value, unescaped (the view escapes) */
    private function renderServiceInfo(array $rows): string
    {
        $info = [];
        foreach ($rows as $key => $value) {
            $info[$this->t($key)] = $value !== '' ? $value : '—';
        }
        $view = $this->moduleView('service_info');
        $view->set('service_info', $info);
        return $view->fetch();
    }

    // =========================================================================
    // Cron tasks — daily status check + grace-period expiry
    // =========================================================================

    /**
     * DRIFT-404-01: a server whose lookups include at least this many missing sub-clients,
     * and more missing than found, is treated as a token/org mistake, not as deleted
     * sub-clients. Same threshold as paneldns-whmcs and paneldns-reseller-whmcs.
     */
    public const MASS_NOT_FOUND_MIN = 3;

    /** DRIFT-404-01: service field set (to the date) on a service whose sub-client was not found. */
    public const NOT_FOUND_FIELD = 'drift_not_found';

    /**
     * Daily status check: compares every live service with its PanelDNS sub-client.
     *
     * DRIFT-404-01, as the WHMCS modules: a missing sub-client never cancels the Blesta
     * service. It is logged and the service gets the `drift_not_found` field (shown on the
     * admin tab); when most of a server's sub-clients are missing (looksLikeWrongOrg()), or
     * the server refuses the token, that server's services are left alone and one log line
     * names it. A 429 stops the run; the next one carries on.
     *
     * DRIFT-TRUTH-01, as the WHMCS modules: Blesta is the source of truth for a service's
     * status, and this only tightens (decideDrift()).
     *
     * DRIFT-ALL-01 (3.3.0): the statuses come from the sub-client list, 50 to a request, so a
     * run covers every service. It looked them up one by one and stopped at the first 100.
     */
    private function runDriftSync(): void
    {
        $count = ['checked' => 0, 'fixed' => 0, 'flagged' => 0, 'reported' => 0, 'errors' => 0];
        $notes = [];

        foreach ($this->allModuleRows() as $row) {
            $server = 'server "' . (string) ($row->meta->name ?? $row->id) . '" (#' . (int) $row->id . ')';
            try {
                $stop = $this->driftSyncServer($row, $server, $count, $notes);
            } catch (Throwable $e) {
                $count['errors']++;
                $notes[] = $server . ': ' . $e->getMessage();
                $stop    = false;
            }
            if ($stop) {
                $notes[] = 'Stopped early: PanelDNS answered "too many requests" (HTTP 429); the next run carries on.';
                break;
            }
        }

        $this->logRun('paneldns_drift_sync', $count, $notes);
    }

    /** The status check for one server. True when the whole run has to stop (HTTP 429). */
    private function driftSyncServer(object $row, string $server, array &$count, array &$notes): bool
    {
        foreach ($this->serverNotices($row, false) as $notice) {
            $notes[] = $server . ': ' . $notice;
        }

        $services = [];
        foreach ($this->servicesOnRow($row, 'all') as $service) {
            // A cancelled service is done, or waiting out its grace period.
            if ((string) ($service->status ?? '') !== 'canceled' && $this->getSubClientId($service)) {
                $services[] = $service;
            }
        }
        if ($services === []) {
            return false;
        }

        $api  = $this->makeApiFromRow($row);
        $list = $api->getAllPages('/api/v1/sub-clients');
        if (!$list['ok']) {
            if ((int) $list['status'] === 429) {
                return true;
            }
            $count['errors']++;
            $notes[] = $server . ': ' . (in_array((int) $list['status'], [401, 403], true)
                ? 'PanelDNS refused the API token; no service was changed. Check the server\'s API token.'
                : 'the sub-client list could not be read (HTTP ' . (int) $list['status'] . '); no service was changed.');
            return false;
        }

        $statuses = [];
        foreach ($list['data'] as $account) {
            if (is_array($account) && isset($account['id'])) {
                $statuses[(int) $account['id']] = (string) ($account['status'] ?? '');
            }
        }

        $found    = 0;
        $notFound = [];
        $early    = false;
        foreach ($services as $service) {
            $id     = (int) $this->getSubClientId($service);
            $status = $statuses[$id] ?? null;

            if ($status === null) {
                // Not in the list: ask for it by ID before calling it missing.
                $resp = $api->getSubClient($id);
                if ($resp['status'] === 429) {
                    return true;
                }
                if ($resp['status'] === 404) {
                    $notFound[] = $service;
                    if ($found === 0 && count($notFound) >= self::MASS_NOT_FOUND_MIN) {
                        $early = true;
                        break;
                    }
                    continue;
                }
                if (!$resp['ok']) {
                    $count['errors']++;
                    continue;
                }
                $status = (string) ($resp['data']['status'] ?? '');
            }

            $found++;
            $count['checked']++;
            if ($this->applyDrift($api, $service, $id, $status, $count, $notes)) {
                return true;
            }
        }

        if ($notFound === []) {
            return false;
        }
        if (self::looksLikeWrongOrg(count($notFound), $found + count($notFound), $early)) {
            $notes[] = $server . ': ' . count($notFound) . ' of ' . ($found + count($notFound)) . ' sub-clients were not found in'
                . ' PanelDNS. No service was flagged: check that the API token belongs to the right PanelDNS organisation.';
            return false;
        }
        foreach ($notFound as $service) {
            $notes[] = 'Service #' . (int) $service->id . ': sub-client ' . $this->getSubClientId($service) . ' was not found in'
                . ' PanelDNS. The service was not changed. If the sub-client was deleted on purpose, cancel the service;'
                . ' otherwise check its sub-client ID.';
            if ((string) $this->getServiceField($service, self::NOT_FOUND_FIELD) === ''
                && $this->storeServiceField($service, self::NOT_FOUND_FIELD, date('Y-m-d'))) {
                $count['flagged']++;
            }
        }
        return false;
    }

    /** Act on one service and its sub-client's status. True when the run has to stop (HTTP 429). */
    private function applyDrift(PanelDnsApi $api, object $service, int $id, string $status, array &$count, array &$notes): bool
    {
        $serviceId    = (int) $service->id;
        $blestaStatus = (string) ($service->status ?? '');

        switch ($action = self::decideDrift($blestaStatus, $status)) {
            case null:
                break;
            case 'upstream:suspend':
                // Blesta suspended the service; the sub-client must not stay usable.
                $resp = $api->patchSubClient($id, ['status' => 'suspended']);
                if ($resp['status'] === 429) {
                    return true;
                }
                if ($resp['ok']) {
                    $count['fixed']++;
                    $notes[] = "Service #{$serviceId} is suspended in Blesta but its sub-client {$id} was active; suspended it again.";
                } else {
                    $count['errors']++;
                }
                break;
            case 'blesta:suspended':
                if ($this->suspendInBlesta($serviceId)) {
                    $count['fixed']++;
                    $notes[] = "Service #{$serviceId}: sub-client {$id} is suspended in PanelDNS; suspended the service in Blesta too.";
                } else {
                    $count['errors']++;
                }
                break;
            default:
                $count['reported']++;
                $notes[] = "Drift reported, not applied: service #{$serviceId} is \"" . preg_replace('/[^a-z_]/', '', $blestaStatus)
                    . "\" in Blesta, sub-client {$id} is \"{$status}\" in PanelDNS ({$action}). Change whichever is wrong.";
        }

        // Found again (e.g. the ID was corrected): clear an old flag. A live service has no
        // deletion date either (GRACE-01).
        foreach ([self::NOT_FOUND_FIELD, 'grace_period_deadline'] as $field) {
            if ((string) $this->getServiceField($service, $field) !== '') {
                $this->storeServiceField($service, $field, '');
            }
        }
        return false;
    }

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

    /**
     * DRIFT-404-01: are these missing sub-clients a token/org mistake rather than deletions?
     * Same rule as the WHMCS modules' DriftSync::looksLikeWrongOrg().
     */
    public static function looksLikeWrongOrg(int $notFound, int $answered, bool $stoppedEarly): bool
    {
        if ($stoppedEarly) return true;
        return $notFound >= self::MASS_NOT_FOUND_MIN && $notFound * 2 > $answered;
    }

    /**
     * GRACE-01: delete the sub-clients of cancelled services whose grace period has ended.
     *
     * GRACE-SAFE-01 (3.3.0): a sub-client is deleted only when, read again just before, the
     * service is still cancelled, still on this server and still linked to that sub-client,
     * its deletion date has come and belongs to this cancellation, and no live service uses
     * the same sub-client. Anything that cannot be confirmed is left for the next run.
     */
    private function runGraceExpiry(): void
    {
        $count = ['due' => 0, 'deleted' => 0, 'kept' => 0, 'errors' => 0];
        $notes = [];

        foreach ($this->allModuleRows() as $row) {
            try {
                foreach ($this->servicesOnRow($row, 'canceled') as $listed) {
                    $this->expireService($row, (int) ($listed->id ?? 0), $count, $notes);
                }
            } catch (Throwable $e) {
                $count['errors']++;
                $notes[] = 'server #' . (int) $row->id . ': ' . $e->getMessage();
            }
        }

        $this->logRun('paneldns_grace_expiry', $count, $notes);
    }

    private function expireService(object $row, int $serviceId, array &$count, array &$notes): void
    {
        $service = $serviceId > 0 ? $this->Services->get($serviceId) : null;
        if (!is_object($service)
            || (string) ($service->status ?? '') !== 'canceled'
            || (int) ($service->module_row_id ?? 0) !== (int) $row->id) {
            return;
        }

        $id       = $this->getSubClientId($service);
        $deadline = (string) $this->getServiceField($service, 'grace_period_deadline');
        if (!$id || preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline) !== 1 || $deadline > date('Y-m-d')) {
            return;
        }
        $count['due']++;

        // A date from an earlier cancellation says nothing about this one.
        $cancelled = substr((string) ($service->date_canceled ?? ''), 0, 10);
        if ($cancelled === '' || $deadline < $cancelled) {
            $count['kept']++;
            $notes[] = "Service #{$serviceId}: its deletion date ({$deadline}) does not belong to this cancellation, so"
                . " sub-client {$id} was kept. Delete it in PanelDNS if it is no longer needed.";
            return;
        }

        $live = $this->liveServicesLinkedTo($row, $id, $serviceId);
        if ($live === null) {
            $count['errors']++;
            $notes[] = "Service #{$serviceId}: could not check whether another service uses sub-client {$id}, so it was kept.";
            return;
        }
        if ($live !== []) {
            $count['kept']++;
            $notes[] = "Service #{$serviceId}: sub-client {$id} is used by service #" . implode(', #', $live) . ', so it was kept.';
            $this->storeServiceField($service, 'grace_period_deadline', '');
            return;
        }

        $resp = $this->makeApiFromRow($row)->deleteSubClient($id);
        if ($resp['ok'] || $resp['status'] === 404) {
            $count['deleted']++;
            $this->storeServiceField($service, 'grace_period_deadline', '');
        } else {
            $count['errors']++;
            $notes[] = "Service #{$serviceId}: sub-client {$id} could not be deleted (HTTP " . (int) $resp['status'] . '); the next run tries again.';
        }
    }

    private function logRun(string $task, array $count, array $notes): void
    {
        $this->log($task, (string) json_encode($count + ['notes' => $notes], JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'output', $count['errors'] === 0);
    }

    /**
     * Every service on a server row with the given status ('all' for any).
     *
     * SERVICE-LIST-01 (3.3.0): getAll() is not paged. getList() was asked for its first page
     * only, and with arguments in the wrong places.
     * https://source-docs.blesta.com/classes/Services.html
     *
     * @return object[]
     */
    private function servicesOnRow(object $row, string $status): array
    {
        Loader::loadModels($this, ['Services']);

        $services = [];
        $all      = $this->Services->getAll(
            ['date_added' => 'DESC'],
            true,
            ['module_id' => (int) $row->module_id, 'status' => $status],
            ['services.module_row_id' => (int) $row->id]
        );
        foreach (is_array($all) ? $all : [] as $service) {
            // A list entry may come without its fields or its server.
            if (!isset($service->fields, $service->module_row_id)) {
                $service = $this->Services->get((int) ($service->id ?? 0));
            }
            if (is_object($service) && (int) ($service->module_row_id ?? 0) === (int) $row->id) {
                $services[] = $service;
            }
        }
        return $services;
    }

    /** Suspend a service in Blesta only: its sub-client already is. */
    private function suspendInBlesta(int $serviceId): bool
    {
        Loader::loadModels($this, ['Services']);
        $this->Services->suspend($serviceId, ['use_module' => 'false']);
        return empty($this->Services->errors());
    }

    // =========================================================================
    // Security helpers
    // =========================================================================

    private function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    /**
     * CSRF-01: generate or return an existing per-service CSRF token.
     *
     * Token is stored in $_SESSION['paneldns_csrf_{serviceId}'].
     * Service-scoped: a token from one product cannot mutate another. It is in addition to
     * the token Blesta's own Form helper puts in every form.
     */
    private function csrfToken(int $serviceId): string
    {
        $this->startSession();
        $key = 'paneldns_csrf_' . $serviceId;
        if (empty($_SESSION[$key])) {
            $_SESSION[$key] = bin2hex(random_bytes(24));
        }
        return $_SESSION[$key];
    }

    /** CSRF-01: the posted `csrf` field against the session's token, in constant time. */
    private function csrfVerify(int $serviceId): bool
    {
        $this->startSession();
        $expected = (string) ($_SESSION['paneldns_csrf_' . $serviceId] ?? '');
        return $expected !== '' && hash_equals($expected, $this->field('csrf'));
    }

    /**
     * CSRF-01: rotate the token after each successful mutation (prevents replay).
     */
    private function csrfRotate(int $serviceId): void
    {
        $this->startSession();
        $_SESSION['paneldns_csrf_' . $serviceId] = bin2hex(random_bytes(24));
    }

    /**
     * RATE-01: session-based rate limit — 60 requests/60s per sub-client.
     * True when the limit is exceeded (the caller should not carry on).
     */
    private function rateLimit(int $subClientId): bool
    {
        $this->startSession();

        $rlKey = 'paneldns_rl_'    . $subClientId;
        $tsKey = 'paneldns_rl_ts_' . $subClientId;
        $now   = time();

        if ($now - (int) ($_SESSION[$tsKey] ?? 0) >= 60) {
            $_SESSION[$rlKey] = 1;
            $_SESSION[$tsKey] = $now;
            return false;
        }
        $_SESSION[$rlKey] = (int) ($_SESSION[$rlKey] ?? 0) + 1;
        return $_SESSION[$rlKey] > 60;
    }

    // =========================================================================
    // Messages
    // =========================================================================

    /** Store a message ('success', 'warning' or 'error') for the next page of this service. */
    private function flash(int $serviceId, string $type, string $message): void
    {
        $this->startSession();
        $_SESSION['paneldns_flash_' . $serviceId] = ['type' => $type, 'msg' => mb_strcut($message, 0, 512, 'UTF-8')];
    }

    /**
     * The stored message, once, as the list the views read. Unescaped: the views escape it.
     *
     * @return list<array{type: string, msg: string}>
     */
    private function flashMessages(int $serviceId): array
    {
        $this->startSession();
        $key   = 'paneldns_flash_' . $serviceId;
        $flash = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return is_array($flash) ? [$flash] : [];
    }

    /**
     * WHITE-LABEL-01: what a customer is told when a request failed: which action it was
     * (`$key`) and, only when it is about what they typed, why.
     *
     * A 409 or 422 is about the request, so its text is shown, unless it names PanelDNS, the
     * reseller's plan or anything else that is not the customer's. Every other answer (a
     * refused token, a lapsed plan, a server fault) is the hosting company's to deal with:
     * the customer is asked to contact them, and the module log has the answer.
     */
    private function customerError(array $resp, string $key): string
    {
        $status = (int) ($resp['status'] ?? 0);
        $text   = trim((string) ($resp['error'] ?? ''));
        $why    = $this->t('dns.error_support');

        if ($status === 429) {
            $why = $this->t('dns.error_rate_limit');
        } elseif ($status === 409 || $status === 422) {
            $private = '/paneldns|\bplan\b|upgrad|organi[sz]ation|\borg\b|subscri|billing|invoice|resell|provider|server'
                . '|token|https?:|sub-?client|platform|dashboard|\bapi\b|\badmin/i';
            if ($text !== '' && mb_strlen($text) <= 300 && preg_match('/^HTTP \d+$/', $text) !== 1
                && preg_match($private, $text) !== 1) {
                $why = $text;
            } elseif (preg_match('/\blimit\b/i', $text) === 1) {
                $why = $this->t('dns.error_limit');
            }
        }
        return $this->t($key) . ' ' . $why;
    }

    /**
     * What staff are told when a request failed. Plain text without < and >, so it is safe
     * whether or not the page showing it escapes it.
     */
    private function staffError(array $resp, string $key): string
    {
        $status = (int) ($resp['status'] ?? 0);
        $text   = trim((string) ($resp['error'] ?? ''));

        $why = match (true) {
            $status === 0   => $this->t('staff_error.unreachable'),
            $status === 401 => $this->t('staff_error.token'),
            $status === 403 => $this->t('staff_error.forbidden', $text),
            default         => $this->t('staff_error.answer', $status, $text),
        };
        return str_replace(['<', '>'], '', mb_strcut($this->t($key) . ' ' . $why, 0, 512, 'UTF-8'));
    }

    // =========================================================================
    // Validation helpers
    // =========================================================================

    /** @return string|null Error message, or null if valid. */
    private function validateZoneName(string $name): ?string
    {
        if ($name === '') {
            return $this->t('dns.error_zone_name_required');
        }
        if (strlen($name) > 253 || !preg_match('/^[a-zA-Z0-9]([a-zA-Z0-9_\-]|\.[a-zA-Z0-9])*$/', $name)) {
            return $this->t('dns.error_zone_name_invalid');
        }
        return null;
    }

    /**
     * The record a client-area form holds. RECORD-FORM-01: the inputs of a type with several
     * parts are put together into its value, unless the form had the value as one field.
     *
     * @return array{name: string, type: string, content: string, ttl: string, priority: string}
     */
    private function postedRecord(string $zoneName): array
    {
        $record = [];
        foreach (['name', 'type', 'content', 'ttl', 'priority'] as $key) {
            $record[$key] = $this->field($key);
        }
        $record['type'] = strtoupper($record['type']);

        $layout = self::RECORD_LAYOUT[$record['type']][0] ?? null;
        if ($layout !== null && !isset($this->dnsTab->form['content'])) {
            $record['content'] = trim((string) preg_replace_callback('/\{(\w+)\}/', fn ($m) => $this->field($m[1]), $layout));
        }
        return $this->completeRecord($record, $zoneName);
    }

    /** Fill in a blank name, and `@` as the value of a record that points to a host. */
    private function completeRecord(array $record, string $zoneName): array
    {
        $record['name'] = $record['name'] !== '' ? $record['name'] : '@';
        if ($record['content'] === '@' && in_array($record['type'], self::HOST_TYPES, true)) {
            $record['content'] = $zoneName;
        }
        return $record;
    }

    /**
     * RECORD-FORM-01: a stored value as the inputs of its type's form, or null when it cannot
     * be shown that way without changing it; the form then has the value as one field.
     *
     * @return array<string, string>|null
     */
    private function recordParts(string $type, string $content): ?array
    {
        if (!isset(self::RECORD_LAYOUT[$type])) {
            return ['content' => $content];
        }
        if (preg_match(self::RECORD_LAYOUT[$type][1], $content, $found) !== 1) {
            return null;
        }
        $parts = [];
        foreach (array_diff_key(self::RECORD_FIELDS[$type], ['priority' => '']) as $key => $label) {
            $parts[$key] = (string) ($found[$key] ?? '');
            if (isset(self::RECORD_CHOICES[$key]) && !isset(self::RECORD_CHOICES[$key][$parts[$key]])) {
                return null;
            }
        }
        return $parts;
    }

    /** @return array{string, string}|null The input that is wrong ('' = the whole record) and what to say, or null. */
    private function recordProblem(array $record): ?array
    {
        ['name' => $name, 'type' => $type, 'content' => $content, 'ttl' => $ttl, 'priority' => $priority] = $record;

        // SEC-M02: allowlist record type.
        if (!in_array($type, self::ALLOWED_RECORD_TYPES, true)) {
            return ['', $this->t('dns.error_record_type_invalid')];
        }
        if (strlen($name) > 253 || preg_match('/[\x00-\x20\x7F]/', $name)) {
            return ['name', $this->t('dns.error_record_name_invalid')];
        }
        // Content: ≤4096 chars, no control characters (injection risk in zone files).
        if ($content === '' || strlen($content) > 4096 || preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $content)) {
            return ['content', $this->t('dns.error_record_content_invalid')];
        }
        if ($ttl !== '' && (!ctype_digit($ttl) || (int) $ttl < self::TTL_MIN || (int) $ttl > self::TTL_MAX)) {
            return ['ttl', $this->t('dns.error_record_ttl', self::TTL_MIN, self::TTL_MAX)];
        }
        if (($priority === '' && $type === 'MX') || ($priority !== '' && (!ctype_digit($priority) || (int) $priority > 65535))) {
            return ['priority', $this->t('dns.error_record_priority')];
        }

        // The value itself. PanelDNS checks it too; these answers are in the reader's language.
        return match (true) {
            $type === 'A'    => filter_var($content, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? null : ['content', $this->t('dns.error_record_ipv4')],
            $type === 'AAAA' => filter_var($content, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? null : ['content', $this->t('dns.error_record_ipv6')],
            in_array($type, self::HOST_TYPES, true) => preg_match('/^[a-z0-9_][a-z0-9_.-]*$/i', $content) === 1
                && !filter_var(rtrim($content, '.'), FILTER_VALIDATE_IP) ? null : ['content', $this->t('dns.error_record_host')],
            isset(self::RECORD_LAYOUT[$type]) => preg_match(self::RECORD_LAYOUT[$type][1], $content) === 1
                ? null : [$this->wrongPart($type), $this->t('dns.error_record_parts')],
            default => null,
        };
    }

    /** The first input of a posted record that cannot be right, or '' when none stands out. */
    private function wrongPart(string $type): string
    {
        if ($this->dnsTab === null || isset($this->dnsTab->form['content'])) {
            return 'content';
        }
        foreach (array_keys(self::RECORD_FIELDS[$type]) as $name) {
            $value = $this->field($name);
            $right = match (true) {
                in_array($name, ['priority', 'params', 'letters', 'service', 'regexp'], true) => true,
                isset(self::RECORD_NUMBERS[$name]) => preg_match('/^\d{1,5}$/', $value) === 1,
                $name === 'data'                   => preg_match('/^[0-9a-f]{4,}$/i', $value) === 1 && ($type !== 'SSHFP' || strlen($value) >= 40),
                default                            => $value !== '' && preg_match('/[\s"]/', $value) !== 1,
            };
            if (!$right) {
                return $name;
            }
        }
        return '';
    }

    /**
     * The record to send, once recordProblem() has passed. RECORD-PRIO-01 (3.3.0): a blank
     * priority is sent as null. It was left out, and PanelDNS keeps what is not sent, so a
     * priority could not be removed.
     */
    private function recordPayload(array $record): array
    {
        return [
            'name'     => $record['name'],
            'type'     => $record['type'],
            'content'  => $record['content'],
            'ttl'      => $record['ttl'] !== '' ? (int) $record['ttl'] : 3600,
            'priority' => $record['priority'] !== '' ? (int) $record['priority'] : null,
        ];
    }

    /**
     * ALIAS-01 (3.3.0): customerError() for a record. PanelDNS refuses an ALIAS record for
     * reasons it explains in terms of the reseller's DNS servers, so the customer gets the
     * rules instead.
     */
    private function recordError(array $resp, string $key, string $type): string
    {
        return $type === 'ALIAS' && in_array((int) $resp['status'], [403, 422], true)
            ? $this->t($key) . ' ' . $this->t('dns.error_alias')
            : $this->customerError($resp, $key);
    }

    // =========================================================================
    // API + data helpers
    // =========================================================================

    /** SEC-OWN: the zone, when it belongs to this service's sub-client; null otherwise. */
    private function fetchOwnZone(int $zoneId): ?array
    {
        return $this->ownZone($this->dnsTab->api, $this->dnsTab->account, $zoneId);
    }

    /** SEC-OWN: the zone, when it belongs to this account. */
    private function ownZone(PanelDnsApi $api, int $account, int $zoneId): ?array
    {
        if ($zoneId <= 0) {
            return null;
        }
        $resp = $api->get("/api/v1/zones/{$zoneId}");
        $zone = $resp['ok'] ? $resp['data'] : null;

        return is_array($zone) && (int) ($zone['sub_client_id'] ?? 0) === $account ? ['id' => $zoneId] + $zone : null;
    }

    /**
     * CACHE-01 (3.3.0): an answer about this account, kept in the session for five minutes so
     * that opening a page does not ask PanelDNS for everything again. The key holds the server
     * (its address and token) and the account, so nothing is shared between services of
     * different accounts. Null (a failure) is never kept. Every action forgets the account's
     * answers first.
     */
    private function cached(string $what, callable $load)
    {
        $this->startSession();
        $key = $this->cachePrefix() . $what;
        $now = time();
        $hit = $_SESSION['paneldns_cache'][$key] ?? null;
        if (is_array($hit) && $now - (int) ($hit['ts'] ?? 0) < self::CACHE_SECONDS) {
            return $hit['value'];
        }

        $value = $load();
        $kept  = array_filter((array) ($_SESSION['paneldns_cache'] ?? []),
            static fn ($entry) => $now - (int) ($entry['ts'] ?? 0) < self::CACHE_SECONDS);
        unset($kept[$key]);
        if ($value !== null) {
            $kept[$key] = ['ts' => $now, 'value' => $value];
        }
        $_SESSION['paneldns_cache'] = array_slice($kept, -50, null, true);
        return $value;
    }

    private function forgetCached(): void
    {
        $this->startSession();
        $prefix = $this->cachePrefix();
        $_SESSION['paneldns_cache'] = array_filter((array) ($_SESSION['paneldns_cache'] ?? []),
            static fn ($key) => !str_starts_with((string) $key, $prefix), ARRAY_FILTER_USE_KEY);
    }

    private function cachePrefix(): string
    {
        return $this->dnsTab->api->identityHash() . '|' . $this->dnsTab->account . '|';
    }

    /**
     * What a zone's row says: 'active', 'suspended', 'not_live' or 'other'.
     *
     * NOT-LIVE-01 (3.3.0): `provider_id` null means the zone is on no DNS server, so nothing
     * answers for it, although PanelDNS calls it active.
     */
    private function zoneState(array $zone): string
    {
        if (array_key_exists('provider_id', $zone) && $zone['provider_id'] === null) {
            return 'not_live';
        }
        $status = (string) ($zone['status'] ?? 'active');
        return in_array($status, ['active', 'suspended'], true) ? $status : 'other';
    }

    /**
     * DNSSEC-01: the DNSSEC state of a zone, or null when it cannot be told or is not offered.
     *
     * @return array{enabled: bool, disable_pending: bool, ds_records: string[]}|null
     */
    private function fetchDnssecStatus(int $zoneId): ?array
    {
        $resp = $this->dnsTab->api->get("/api/v1/zones/{$zoneId}/dnssec");
        $data = $resp['ok'] ? $resp['data'] : null;
        if (!is_array($data)) {
            return null;
        }
        return [
            'enabled'         => !empty($data['enabled']),
            'disable_pending' => !empty($data['disable_pending']),
            'ds_records'      => array_values(array_filter((array) ($data['ds_records'] ?? []), 'is_string')),
        ];
    }

    private function accountNameservers(): array
    {
        return $this->generalNameservers($this->dnsTab->api, $this->dnsTab->package, $this->dnsTab->row);
    }

    /**
     * NS-CARD-01: the nameservers to give a customer when a zone has none of its own: the
     * package's, else the server's, else what PanelDNS says new zones get. The last is kept
     * in the session for five minutes.
     *
     * NS-CARD-02 (3.3.0): the names typed on the package and the server were never shown.
     *
     * @return string[]
     */
    private function generalNameservers(PanelDnsApi $api, $package, $row): array
    {
        foreach ([$package, $row] as $source) {
            $names = [];
            foreach (self::NS_FIELDS as $field) {
                $names[] = $this->packageOption($source, $field);
            }
            if (array_filter($names) !== []) {
                return array_values(array_filter($names));
            }
        }

        // CACHE-KEY-01: identityHash() is a truncated hash of the base URL and token, so two
        // servers never share an entry and a rotated token misses.
        $this->startSession();
        $key    = 'paneldns_ns_' . $api->identityHash();
        $cached = $_SESSION[$key] ?? null;
        if (is_array($cached) && !empty($cached['ns']) && time() - (int) ($cached['ts'] ?? 0) < 300) {
            return $cached['ns'];
        }

        // NS-EFFECTIVE-01: the names new zones actually get (`effective`), not the configured
        // white-label names, which may be unverified.
        $names          = $api->orgNameservers();
        $_SESSION[$key] = ['ns' => $names, 'ts' => time()];
        return $names;
    }

    // =========================================================================
    // Internal helpers
    // =========================================================================

    /**
     * @internal test seam: when set, called with (base URL, token, module) instead of
     * building a real client. Never set in production.
     * @var null|\Closure(string, string, Paneldns): PanelDnsApi
     */
    public static $apiFactory = null;

    private function loadApiClass(): void
    {
        require_once dirname(__FILE__) . DS . 'apis' . DS . 'PanelDnsApi.php';
    }

    private function makeApiFromRow($row): PanelDnsApi
    {
        return $this->makeApi((string) ($row->meta->base_url ?? ''), (string) ($row->meta->api_token ?? ''));
    }

    private function makeApi(string $baseUrl, string $token): PanelDnsApi
    {
        $this->loadApiClass();
        return self::$apiFactory !== null
            ? (self::$apiFactory)($baseUrl, $token, $this)
            : new PanelDnsApi($baseUrl, $token, $this);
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
     * All of a service's fields with some changed, for a method whose return replaces them:
     * a field left out would be lost.
     * https://docs.blesta.com/developers/modules/module-methods (editService)
     */
    private function serviceFieldsWith($service, array $changes): array
    {
        $fields = [];
        foreach ((array) ($service->fields ?? []) as $field) {
            if (is_object($field) && isset($field->key) && !array_key_exists((string) $field->key, $changes)) {
                $fields[] = [
                    'key'       => (string) $field->key,
                    'value'     => $field->value ?? '',
                    'encrypted' => (int) ($field->encrypted ?? 0),
                ];
            }
        }
        foreach ($changes as $key => $value) {
            $fields[] = ['key' => $key, 'value' => $value, 'encrypted' => 0];
        }
        return $fields;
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
        $safeEmail = $this->h($email);

        return match (PanelDnsApi::emailConflictReason($resp)) {
            'owner_email_exists', 'user_email_exists' => $this->t('!error.create.account_email_exists', $safeEmail),
            'sub_client_email_exists'                 => $this->t('!error.create.sub_client_email_exists', $safeEmail),
            default                                   => $this->staffError($resp, '!error.create.failed'),
        };
    }

    /**
     * SEC-LINK-03: bind an existing PanelDNS sub-client to an unlinked service.
     *
     * The only path besides addService() that writes sub_client_id. It is admin-only
     * (rendered on the admin service tab), per-service, and keyed by the PanelDNS-issued
     * sub-client ID the admin types — never by email or any Blesta client field. It
     * refuses unless the admin ticks the confirmation, the ID exists in this reseller's
     * PanelDNS org, and no other Blesta service already stores it.
     *
     * @return array{error: ?string, id: ?int, email: ?string}
     */
    private function linkExistingSubClient($service, array $post): array
    {
        $fail = fn (string $key, ...$args): array => [
            'error' => $this->t('admin_actions.' . $key, ...$args),
            'id'    => null,
            'email' => null,
        ];

        $raw = is_scalar($post['link_sub_client_id'] ?? null) ? trim((string) $post['link_sub_client_id']) : '';
        if (!ctype_digit($raw) || (int) $raw <= 0) {
            return $fail('link_error_id');
        }
        if (($post['link_confirm'] ?? '') !== '1') {
            return $fail('link_error_confirm');
        }

        $subClientId = (int) $raw;
        $serviceId   = (int) ($service->id ?? 0);
        $row         = $this->getModuleRow();
        if (!$row || $serviceId <= 0) {
            return $fail('link_error_lookup');
        }

        // The reseller token scopes this lookup to the reseller's own org.
        $resp = $this->makeApiFromRow($row)->getSubClient($subClientId);
        if (empty($resp['ok']) || !is_array($resp['data'] ?? null)) {
            return $fail((int) ($resp['status'] ?? 0) === 404 ? 'link_error_not_found' : 'link_error_lookup');
        }

        $others = $this->servicesLinkedTo($row, $subClientId, $serviceId);
        if ($others === null) {
            // Fail closed: an unverifiable link could bind two customers to one account.
            return $fail('link_error_lookup');
        }
        if ($others !== []) {
            return $fail('link_error_in_use', implode(', ', $others));
        }

        // Store PanelDNS's own email for the sub-client, not a Blesta value.
        $email = (string) ($resp['data']['email'] ?? '');
        if (!$this->storeServiceField($service, 'sub_client_id', (string) $subClientId)) {
            return $fail('link_error_store');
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
     * IDs of other Blesta services that already store the given sub_client_id of this
     * server's PanelDNS. Null when that cannot be determined (callers must fail closed).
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
            if (isset($hit->module_row_id) && !$this->isSamePanel($row, (int) $hit->module_row_id)) {
                continue; // On another PanelDNS, where the same ID is another sub-client.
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
     * Is this the same server, or another entry for the same PanelDNS address? Sub-client IDs
     * are unique per PanelDNS, so two such entries share them. An unknown server counts as
     * the same one.
     */
    private function isSamePanel(object $row, int $otherRowId): bool
    {
        foreach ($this->allModuleRows() as $other) {
            if ((int) $other->id === $otherRowId) {
                return $otherRowId === (int) $row->id || strcasecmp(
                    rtrim((string) ($other->meta->base_url ?? ''), '/'),
                    rtrim((string) ($row->meta->base_url ?? ''), '/')
                ) === 0;
            }
        }
        return true;
    }

    /**
     * CANCEL-SAFE-01: servicesLinkedTo(), without the services that are cancelled themselves.
     * Null when that cannot be determined: nothing may be deleted then.
     *
     * @return int[]|null
     */
    private function liveServicesLinkedTo($row, int $subClientId, int $excludeServiceId): ?array
    {
        $ids = $this->servicesLinkedTo($row, $subClientId, $excludeServiceId);
        if ($ids === null) {
            return null;
        }

        $live = [];
        foreach ($ids as $id) {
            $service = $this->Services->get($id);
            if (!is_object($service)) {
                return null;
            }
            if ((string) ($service->status ?? '') !== 'canceled') {
                $live[] = $id;
            }
        }
        return $live;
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
     * JavaScript sees it.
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

    /**
     * BLESTA-LOAD-03: the base class already has a public getModuleRows(); a private one here
     * stopped the class from loading.
     */
    private function allModuleRows(): array
    {
        $rows = $this->getModuleRows();
        return is_array($rows) ? $rows : [];
    }

    /**
     * SETUP-01 (3.3.0): one server: whether it works, the PanelDNS sub-clients behind it with
     * the services they belong to, and the services that have none yet, which staff can set up
     * together. https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
     * (manageModule: `$vars` holds what was posted)
     */
    private function renderServerPage($module, object $row, array $vars): string
    {
        // getModuleRow() and the services list both go by the row's module.
        $row     = $this->getModuleRow((int) $row->id) ?: $row;
        $results = null;
        $error   = null;
        if (($vars['pdns_manage_action'] ?? '') === 'setup') {
            if (($vars['setup_confirm'] ?? '') === '1') {
                $results = $this->setUpServices($row);
            } else {
                $error = $this->t('manage.setup_error_confirm');
            }
        }

        $waiting = [];
        $linked  = [];
        foreach (['active', 'suspended'] as $status) {
            foreach ($this->servicesOnRow($row, $status) as $service) {
                $subClientId = $this->getSubClientId($service);
                if ($subClientId) {
                    $linked[$subClientId][] = $service;
                } else {
                    $waiting[] = $service;
                }
            }
        }

        $notices = $this->serverNotices($row, false);
        $resp    = $this->makeApiFromRow($row)->getAllPages('/api/v1/sub-clients', ['per_page' => 100]);

        $view = $this->moduleView('manage_server', ['Widget']);
        foreach ([
            'module'         => $module,
            'row'            => $row,
            'notices'        => $notices,
            'accounts'       => $resp['ok'] ? $resp['data'] : null,
            'accounts_error' => $resp['ok'] ? null : $this->staffError($resp, 'manage.accounts_error'),
            'truncated'      => !empty($resp['truncated']),
            'linked'         => $linked,
            'waiting'        => $waiting,
            'results'        => $results,
            'error'          => $error,
            'setup_max'      => self::SETUP_MAX,
        ] as $key => $value) {
            $view->set($key, $value);
        }
        return $view->fetch();
    }

    /**
     * SETUP-01: create the sub-client of each service on a server that has none. It only ever
     * creates: an email address PanelDNS already knows is left for staff to look at, exactly
     * as when one service is activated (SEC-LINK-02). No emails are sent.
     *
     * @return array{rows: list<array{service: int, client: int, result: string, text: string}>, stopped: ?string}
     *         result: created, review or error
     */
    private function setUpServices(object $row): array
    {
        Loader::loadModels($this, ['Services', 'Packages']);
        $rows    = [];
        $stopped = null;
        $add     = static function (object $service, string $result, string $text) use (&$rows): void {
            $rows[] = ['service' => (int) $service->id, 'client' => (int) ($service->client_id ?? 0), 'result' => $result, 'text' => $text];
        };

        foreach (array_merge($this->servicesOnRow($row, 'active'), $this->servicesOnRow($row, 'suspended')) as $listed) {
            if ($this->getSubClientId($listed)) {
                continue;
            }
            if (count($rows) >= self::SETUP_MAX) {
                $stopped = $this->t('manage.setup_stopped_max', self::SETUP_MAX);
                break;
            }

            // Read again: another run, or staff, may have set it up since the list was made.
            $service = $this->Services->get((int) $listed->id);
            if (!is_object($service) || $this->getSubClientId($service)
                || !in_array($service->status ?? '', ['active', 'suspended'], true)) {
                continue;
            }
            $package = $this->Packages->get((int) ($service->package->id ?? 0));
            if (!is_object($package)) {
                $add($service, 'error', $this->t('manage.setup_no_package'));
                continue;
            }

            $made = $this->createAccount($row, $package, [
                'client_id'        => $service->client_id ?? null,
                'sub_client_email' => (string) $this->getServiceField($service, 'sub_client_email'),
            ], $this->storedExtras($service));

            if ($made['fields'] === null) {
                $why = html_entity_decode((string) current((array) current($made['errors'])), ENT_QUOTES, 'UTF-8');
                $add($service, $made['conflict'] ? 'review' : 'error', $why);
                // What stops one stops them all: the subscription, the token or too many requests.
                if (isset($made['errors']['module']) || in_array($made['status'], [401, 429], true)
                    || ($made['status'] === 0 && isset($made['errors']['api']))) {
                    $stopped = $this->t('manage.setup_stopped');
                    break;
                }
                continue;
            }

            $stored = true;
            foreach ($made['fields'] as $field) {
                $stored = $this->storeServiceField($service, $field['key'], (string) $field['value']) && $stored;
            }
            $subClientId = (int) $made['fields'][0]['value'];
            if (!$stored) {
                $add($service, 'error', $this->t('manage.setup_not_stored', $subClientId));
                $stopped = $this->t('manage.setup_stopped');
                break;
            }
            if ($service->status === 'suspended') {
                $resp = $this->makeApiFromRow($row)->patchSubClient($subClientId, ['status' => 'suspended']);
                if (!$resp['ok']) {
                    $add($service, 'error', $this->staffError($resp, 'manage.setup_not_suspended'));
                    continue;
                }
            }
            $add($service, 'created', $this->t('manage.setup_created', $subClientId));
        }

        $counts = array_count_values(array_column($rows, 'result'));
        $this->log('setUpServices', 'Server #' . (int) $row->id . ': ' . ($counts['created'] ?? 0) . ' created, '
            . ($counts['review'] ?? 0) . ' for review, ' . ($counts['error'] ?? 0) . ' failed', 'output', empty($counts['error']));
        return ['rows' => $rows, 'stopped' => $stopped];
    }

    /**
     * BLESTA-LOAD-01: build a view the way Blesta's own module template does
     * (plugin-extension_generator lib/templates/module/module.php.tpl): a View on the
     * module's default view directory, with the Form and Html helpers loaded onto it.
     */
    private function moduleView(string $name, array $helpers = []): View
    {
        $this->view = new View($name, 'default');
        $this->view->base_uri = $this->base_uri;
        $this->view->setDefaultView('components' . DS . 'modules' . DS . 'paneldns' . DS);
        Loader::loadHelpers($this, array_merge(['Form', 'Html'], $helpers));

        return $this->view;
    }
}

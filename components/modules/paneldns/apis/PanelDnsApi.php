<?php
/**
 * PanelDnsApi — cURL wrapper for the PanelDNS Reseller API (/api/v1).
 *
 * Used by the Blesta provisioning module to drive sub-client lifecycle.
 * Authenticates with a reseller Bearer token (`<id>|pdns_…`, a Sanctum personal access
 * token) from the reseller's Settings → API Tokens page. Scopes: sub_clients:read/write,
 * zones:read/write, records:read/write.
 *
 * Security (API-GUARD-01, 3.3.0):
 *   - HTTPS only: any other base URL is refused and nothing is sent.
 *   - The server's certificate is always checked.
 *   - The host is resolved and every address checked BEFORE the request, and the request is
 *     pinned to a checked address, so the token only ever goes to a public address.
 *   - The log holds no token, no sign-in link and no response body beyond an error's own
 *     fields (see logCall()).
 */
class PanelDnsApi
{
    private string $baseUrl;
    private string $apiToken;
    private int    $timeout        = 15;
    private int    $connectTimeout = 5;

    /** The parent Module, which receives log entries through logApiCall(). */
    private ?object $module;

    /**
     * `reason` values for a request that was never sent. Callers use them to say what is
     * wrong with the server's address; they never reach a customer.
     */
    public const REASON_NOT_HTTPS   = 'not_https';
    public const REASON_UNRESOLVED  = 'host_not_found';
    public const REASON_NOT_PUBLIC  = 'address_not_public';
    /** `reason` for a request that was sent but got no HTTP answer. */
    public const REASON_UNREACHABLE = 'unreachable';

    public function __construct(string $baseUrl, string $apiToken, ?object $module = null)
    {
        $this->baseUrl  = rtrim(trim($baseUrl), '/');
        $this->apiToken = trim($apiToken);
        $this->module   = $module;
    }

    /**
     * API-GUARD-01: an https:// URL with a host and nothing that could smuggle in another
     * destination (user info, a query or a fragment).
     */
    public static function isHttpsUrl(string $url): bool
    {
        $parts = parse_url(trim($url));
        return is_array($parts)
            && strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            && (string) ($parts['host'] ?? '') !== ''
            && !isset($parts['user']) && !isset($parts['pass'])
            && !isset($parts['query']) && !isset($parts['fragment']);
    }

    // ── Credential check ──────────────────────────────────────────────────────

    /** GET /api/v1/licence-status — validate reseller credentials. */
    public function getLicenceStatus(): array
    {
        return $this->get('/api/v1/licence-status');
    }

    /**
     * GET /api/v1/token — describes the token in use: scopes, days left, whether it is
     * restricted, and the default DNS server. An older PanelDNS has no such endpoint and
     * answers 404; callers then skip the check (TOKEN-CHECK-01).
     */
    public function getToken(): array
    {
        return $this->get('/api/v1/token');
    }

    // ── Sub-client methods ────────────────────────────────────────────────────

    /**
     * POST /api/v1/sub-clients — create a sub-client under this reseller's org.
     *
     * @param array $data {name, email, zone_limit?, max_records?, terms_acknowledged?, terms_version?}
     */
    public function createSubClient(array $data): array
    {
        return $this->post('/api/v1/sub-clients', $data);
    }

    /** GET /api/v1/sub-clients/{id} */
    public function getSubClient(int $id): array
    {
        return $this->get("/api/v1/sub-clients/{$id}");
    }

    /**
     * PATCH /api/v1/sub-clients/{id}
     *
     * Partial update — pass only the fields to change.
     * @param array $data Subset of {name, status, zone_limit, max_records}
     */
    public function patchSubClient(int $id, array $data): array
    {
        return $this->patch("/api/v1/sub-clients/{$id}", $data);
    }

    /** DELETE /api/v1/sub-clients/{id} */
    public function deleteSubClient(int $id): array
    {
        return $this->delete("/api/v1/sub-clients/{$id}");
    }

    /**
     * GET /api/v1/sub-clients/{id}/summary
     * Returns zone count, record count, and limits in one call.
     */
    public function getSubClientSummary(int $id): array
    {
        return $this->get("/api/v1/sub-clients/{$id}/summary");
    }

    /**
     * POST /api/v1/sub-clients/{id}/sso-token
     * Mints a short-lived one-time SSO login URL pointing at the sub-client portal.
     *
     * SEC-SSO-02: the identity is ONLY the PanelDNS-issued sub-client ID stored on the
     * Blesta service. Never send a `user_email` or any other Blesta client field, which the
     * customer controls and Blesta never verifies.
     *
     * PORTAL-ZONE-01 (3.3.0): `zone_id` opens that zone instead of the zone list. PanelDNS
     * 3.245.0+ refuses a zone of another sub-client (422, reason zone_not_of_sub_client); an
     * older one ignores the field and opens the list.
     */
    public function mintSsoToken(int $id, ?int $zoneId = null): array
    {
        return $this->post("/api/v1/sub-clients/{$id}/sso-token", $zoneId === null ? [] : ['zone_id' => $zoneId]);
    }

    // ── Response classification (pure, no I/O) ────────────────────────────────

    /**
     * SEC-LINK-02: classify a failed create as an email collision with an existing
     * PanelDNS account, or null when it is any other failure.
     *
     *   - 'owner_email_exists' / 'user_email_exists' — PanelDNS 3.104.1+ Platform API
     *     409s. This module only calls the reseller sub-client API, so these are not
     *     expected here; they are mapped defensively so a 409 can never be mistaken
     *     for a retryable error.
     *   - 'sub_client_email_exists' — the reseller sub-client API's own 422 when the
     *     email is already used by a sub-client in this reseller org.
     *
     * Callers must surface this to the admin and stop. Never retry with a modified
     * email, and never fall back to looking the existing account up and linking it.
     */
    public static function emailConflictReason(array $resp): ?string
    {
        $reason = (string) ($resp['reason'] ?? '');
        if ($reason === 'owner_email_exists' || $reason === 'user_email_exists') {
            return $reason;
        }

        if ((int) ($resp['status'] ?? 0) === 422 && !empty($resp['errors']['email'])) {
            $messages = strtolower(implode(' ', array_map('strval', (array) $resp['errors']['email'])));
            if (str_contains($messages, 'taken') || str_contains($messages, 'exists')) {
                return 'sub_client_email_exists';
            }
        }

        return null;
    }

    /**
     * SEC-SSO-03: PanelDNS 3.104.1+ refuses to mint SSO for a platform super-admin
     * (403, reason sso_refused_platform_admin). A reseller sub-client can never be one,
     * so this is defensive; it lets callers show a clear message instead of a silent
     * "SSO unavailable".
     */
    public static function isSsoRefusedPlatformAdmin(array $resp): bool
    {
        return (int) ($resp['status'] ?? 0) === 403
            && ($resp['reason'] ?? null) === 'sso_refused_platform_admin';
    }

    // ── Paging and nameservers ────────────────────────────────────────────────

    /** PAGE-01: hard stop for getAllPages(), so a bad `meta` can never loop for ever. */
    public const MAX_PAGES = 100;

    /**
     * PAGE-01: fetch every page of a list endpoint.
     *
     * `/api/v1/zones` and `/api/v1/sub-clients` page at a fixed 50 and ignore `per_page`;
     * `/zones/{id}/records` honours `per_page` 1-500. Asking for 100 and reading one page
     * therefore showed only the first 50 zones. This follows `meta.total` / `meta.per_page`
     * and stops at MAX_PAGES, an empty page, or a response without `meta` (one page).
     *
     * @return array{ok: bool, data: list<array>, error: ?string, status: int, truncated: bool}
     */
    public function getAllPages(string $path, array $query = [], int $maxPages = self::MAX_PAGES): array
    {
        $items = [];
        $maxPages = max(1, $maxPages);

        for ($page = 1; $page <= $maxPages; $page++) {
            $resp = $this->get($path, $query + ['page' => $page]);
            if (!$resp['ok']) {
                return ['ok' => false, 'data' => $items, 'error' => $resp['error'] ?? null,
                        'status' => (int) ($resp['status'] ?? 0), 'truncated' => false];
            }

            // A list body is a JSON array; anything else (an object) is not a page of rows.
            $data = $resp['data'];
            $rows = is_array($data) && array_is_list($data) ? $data : [];
            foreach ($rows as $row) {
                if (is_array($row)) {
                    $items[] = $row;
                }
            }

            $meta    = is_array($resp['meta'] ?? null) ? $resp['meta'] : null;
            $total   = (int) ($meta['total'] ?? 0);
            $perPage = (int) ($meta['per_page'] ?? 0);
            if ($meta === null || $rows === [] || $perPage <= 0 || $page * $perPage >= $total) {
                return ['ok' => true, 'data' => $items, 'error' => null,
                        'status' => (int) $resp['status'], 'truncated' => false];
            }
        }

        // More pages than MAX_PAGES: return what was read and say so.
        return ['ok' => true, 'data' => $items, 'error' => null, 'status' => 200, 'truncated' => true];
    }

    /**
     * NS-EFFECTIVE-01: the nameservers a customer should delegate to, from a
     * GET /api/v1/org/nameservers `data` body.
     *
     * PanelDNS 3.152.0+ sends `effective`: the org's verified white-label names, else its
     * server group's, else the platform defaults. `nameservers` is the configured
     * white-label set, verified or not, so showing it sent customers to names that may not
     * answer. An older server has no `effective`, and then `nameservers` is all there is.
     *
     * @return list<string>
     */
    public static function nameserversFrom(?array $data): array
    {
        if (!is_array($data)) {
            return [];
        }
        $list = array_key_exists('effective', $data) ? $data['effective'] : ($data['nameservers'] ?? []);
        if (!is_array($list)) {
            return [];
        }
        $out = [];
        foreach ($list as $ns) {
            $ns = trim((string) (is_scalar($ns) ? $ns : ''));
            if ($ns !== '') {
                $out[] = $ns;
            }
        }
        return array_values(array_unique($out));
    }

    /** NS-EFFECTIVE-01: GET /api/v1/org/nameservers, reduced to the list to show. */
    public function orgNameservers(): array
    {
        $resp = $this->get('/api/v1/org/nameservers');
        return $resp['ok'] ? self::nameserversFrom(is_array($resp['data']) ? $resp['data'] : null) : [];
    }

    // ── Generic HTTP verbs ────────────────────────────────────────────────────

    public function get(string $path, array $query = []): array
    {
        $url = $this->baseUrl . $path . (!empty($query) ? '?' . http_build_query($query) : '');
        return $this->request('GET', $url);
    }

    public function post(string $path, array $body = []): array
    {
        return $this->request('POST', $this->baseUrl . $path, $body);
    }

    public function patch(string $path, array $body = []): array
    {
        return $this->request('PATCH', $this->baseUrl . $path, $body);
    }

    public function delete(string $path): array
    {
        return $this->request('DELETE', $this->baseUrl . $path);
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    /**
     * UA-VERSION-01 (3.2.4): `paneldns-blesta/<version>`, the version read from the module's
     * config.json, which Blesta itself reads (loadConfig()). Up to 3.2.3 it was a literal
     * that had to be bumped by hand. PanelDNS (3.178.2+) names the integration an org uses
     * from the `paneldns-blesta/` prefix; an unreadable config.json still sends it.
     */
    public static function userAgent(): string
    {
        static $userAgent = null;
        if ($userAgent === null) {
            $config  = json_decode((string) @file_get_contents(dirname(__DIR__) . '/config.json'), true);
            $version = is_array($config) ? (string) ($config['version'] ?? '') : '';
            $userAgent = 'paneldns-blesta/' . (preg_match('/^\d+\.\d+\.\d+$/', $version) === 1 ? $version : 'unknown');
        }
        return $userAgent;
    }

    /** The headers request() sends. */
    private function requestHeaders(): array
    {
        return [
            'Accept: application/json',
            'Authorization: Bearer ' . $this->apiToken,
            'User-Agent: ' . self::userAgent(),
        ];
    }

    private function request(string $method, string $url, ?array $body = null): array
    {
        $method  = strtoupper($method);
        $headers = $this->requestHeaders();

        // API-GUARD-01: the address is checked before anything, the token included, is sent.
        $target = $this->checkedTarget();
        if ($target['refused'] !== null) {
            $this->logCall($method, $url, $body, ['status' => 0, 'raw' => '', 'error' => 'not sent: ' . $target['refused']]);
            return $this->failure($target['refused']);
        }

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => 1,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_RESOLVE        => [$target['pin']],
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => $method,
        ];

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            $headers[] = 'Content-Type: application/json';
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;

        $answer = $this->send($opts);
        $this->logCall($method, $url, $body, $answer);

        if ($answer['error'] !== '') {
            return $this->failure(self::REASON_UNREACHABLE);
        }

        $raw     = $answer['raw'];
        $status  = $answer['status'];
        $decoded = json_decode($raw !== '' ? $raw : 'null', true);
        $decoded = is_array($decoded) ? $decoded : null;
        $ok      = $status >= 200 && $status < 300;

        // Laravel validation failures (422) carry `message` + `errors` instead of the
        // `error` envelope; surface the message for 422 only, so a debug-mode 5xx
        // message can never reach a client-area flash.
        $error = null;
        if (!$ok) {
            $error = $decoded['error']
                ?? ($status === 422 && isset($decoded['message']) ? (string) $decoded['message'] : null)
                ?? "HTTP {$status}";
            $error = is_string($error) ? $error : "HTTP {$status}";
        }

        // ZONE-WARN-01: a 2xx can carry `warning` (a string: the DNS server refused a delete,
        // or the zone is on no DNS server) and `warnings` (a list: template records refused).
        $warnings = [];
        if ($ok && is_array($decoded['warnings'] ?? null)) {
            $warnings = array_values(array_filter($decoded['warnings'], 'is_string'));
        }

        return [
            'ok'       => $ok,
            'status'   => $status,
            'data'     => $decoded !== null ? ($decoded['data'] ?? $decoded) : null,
            'error'    => $error,
            // Machine-readable failure reason (e.g. owner_email_exists, sso_refused_platform_admin).
            'reason'   => $ok ? null : (isset($decoded['reason']) && is_scalar($decoded['reason']) ? (string) $decoded['reason'] : null),
            'errors'   => $ok ? null : (isset($decoded['errors']) && is_array($decoded['errors']) ? $decoded['errors'] : null),
            // DELETE-WARN-01: a 200 delete can carry a `warning` (the DNS server refused).
            'warning'  => $ok && isset($decoded['warning']) && is_string($decoded['warning']) ? $decoded['warning'] : null,
            'warnings' => $warnings,
            // PAGE-01: list endpoints carry {page, per_page, total} here; getAllPages() reads it.
            'meta'     => isset($decoded['meta']) && is_array($decoded['meta']) ? $decoded['meta'] : null,
            'raw_body' => $raw,
        ];
    }

    /** The response array of a request that was not sent, or got no answer. */
    private function failure(string $reason): array
    {
        return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'PanelDNS could not be reached',
                'reason' => $reason, 'errors' => null, 'warning' => null, 'warnings' => [], 'meta' => null, 'raw_body' => ''];
    }

    /**
     * Run one cURL request. Protected so a test can answer without a network.
     *
     * @return array{raw: string, status: int, error: string}
     */
    protected function send(array $opts): array
    {
        $ch = curl_init();
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        // PHP8-CURL-01: the handle is left to be freed by refcount. The explicit close has had
        // no effect since PHP 8.0 and is deprecated in PHP 8.5.
        return [
            'raw'    => is_string($raw) ? $raw : '',
            'status' => (int) curl_getinfo($ch, CURLINFO_HTTP_CODE),
            'error'  => curl_error($ch),
        ];
    }

    /**
     * The IPv4 addresses of a host. Protected so a test can answer without DNS.
     *
     * @return string[]
     */
    protected function resolveHost(string $host): array
    {
        $ips = @gethostbynamel($host);
        return is_array($ips) ? $ips : [];
    }

    /**
     * API-GUARD-01: resolve the server's host and check every address before a request.
     * `pin` is a CURLOPT_RESOLVE entry, so cURL connects to the checked address and does not
     * look the name up a second time.
     *
     * @return array{refused: ?string, pin: string}
     */
    private function checkedTarget(): array
    {
        if (!self::isHttpsUrl($this->baseUrl)) {
            return ['refused' => self::REASON_NOT_HTTPS, 'pin' => ''];
        }

        $host = (string) parse_url($this->baseUrl, PHP_URL_HOST);
        $port = (int) (parse_url($this->baseUrl, PHP_URL_PORT) ?: 443);
        $ips  = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) ? [$host] : $this->resolveHost($host);

        if ($ips === []) {
            return ['refused' => self::REASON_UNRESOLVED, 'pin' => ''];
        }
        foreach ($ips as $ip) {
            if (self::isPrivateIp((string) $ip)) {
                return ['refused' => self::REASON_NOT_PUBLIC, 'pin' => ''];
            }
        }

        return ['refused' => null, 'pin' => "{$host}:{$port}:{$ips[0]}"];
    }

    /**
     * Write the call to Blesta's module log.
     *
     * MODULE-LOG-01 (3.3.0): Module::log() is protected, so it can only be called from inside
     * the module; the module's public logApiCall() passes the entry on.
     * https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md (13)
     *
     * LOG-SAFE-01 (3.3.0): a success logs its status and the id it returned, nothing else: a
     * response can hold a sign-in link or a customer's details. A failure logs its own
     * error fields. The token is removed from every part of the entry.
     *
     * @param array{raw: string, status: int, error: string} $answer
     */
    private function logCall(string $method, string $url, ?array $body, array $answer): void
    {
        if ($this->module === null || !method_exists($this->module, 'logApiCall')) {
            return;
        }

        $status  = $answer['status'];
        $success = $answer['error'] === '' && $status >= 200 && $status < 300;
        $label   = (string) parse_url($url, PHP_URL_HOST) . '|' . $method . ' '
            . (string) preg_replace('#^https?://[^/]*#i', '', $this->redactUrl($url));

        $decoded = json_decode($answer['raw'], true);
        $decoded = is_array($decoded) ? $decoded : [];
        $output  = ['status' => $status];
        if ($answer['error'] !== '') {
            $output['connection'] = $answer['error'];
        }
        if ($success) {
            if (is_array($decoded['data'] ?? null) && is_scalar($decoded['data']['id'] ?? null)) {
                $output['id'] = $decoded['data']['id'];
            }
            foreach (['warning', 'warnings'] as $key) {
                if (!empty($decoded[$key])) {
                    $output[$key] = $decoded[$key];
                }
            }
        } else {
            foreach (['error', 'message', 'reason', 'code', 'errors'] as $key) {
                if (isset($decoded[$key])) {
                    $output[$key] = $decoded[$key];
                }
            }
        }

        $this->module->logApiCall($label, $this->logText($this->redactBody($body ?? [])), 'input', true);
        $this->module->logApiCall($label, $this->logText($this->redactBody($output)), 'output', $success);
    }

    /** One log entry's text: capped, and with the token removed wherever it turned up. */
    private function logText(array $data): string
    {
        $text = (string) json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($this->apiToken !== '') {
            $secret = str_contains($this->apiToken, '|') ? substr((string) strstr($this->apiToken, '|'), 1) : '';
            $text   = str_replace(array_filter([$this->apiToken, $secret]), '[REDACTED]', $text);
        }
        return mb_strcut($text, 0, 2048, 'UTF-8');
    }

    private function redactUrl(string $url): string
    {
        return (string) preg_replace(
            '/([?&])(token|key|password|secret|api_key)=([^&]*)/i',
            '$1$2=[REDACTED]',
            $url
        );
    }

    private function redactBody(array $payload): array
    {
        $copy = [];
        foreach ($payload as $k => $v) {
            $key = strtolower((string) $k);
            if (in_array($key, ['password', 'api_key', 'token', 'secret', 'authorization', 'api_token', 'login_url'], true)
                && !is_array($v)) {
                $copy[$k] = '[REDACTED]';
            } elseif ($key === 'zone_file' && is_string($v)) {
                $copy[$k] = '[' . strlen($v) . ' bytes]';
            } else {
                $copy[$k] = is_array($v) ? $this->redactBody($v) : $v;
            }
        }
        return $copy;
    }

    /** True for anything but a public IPv4 address (IANA special-purpose registry). */
    private static function isPrivateIp(string $ip): bool
    {
        $long = ip2long($ip);
        if ($long === false) {
            return true;
        }
        foreach ([
            ['0.0.0.0',      8],
            ['10.0.0.0',     8],
            ['100.64.0.0',   10],
            ['127.0.0.0',    8],
            ['169.254.0.0',  16],
            ['172.16.0.0',   12],
            ['192.0.0.0',    24],
            ['192.0.2.0',    24],
            ['192.168.0.0',  16],
            ['198.18.0.0',   15],
            ['198.51.100.0', 24],
            ['203.0.113.0',  24],
            ['224.0.0.0',    4],
            ['240.0.0.0',    4],
        ] as [$subnet, $bits]) {
            $mask = -1 << (32 - $bits);
            if (($long & $mask) === (ip2long($subnet) & $mask)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Stable, non-reversible identifier for this server + credential pair.
     *
     * Used to key the licence cache and the nameserver session cache (CACHE-KEY-01) so
     * two configured PanelDNS servers, or the same server after a token rotation, never
     * share a cached licence verdict or nameserver list. Truncated
     * to 16 hex chars: it is a cache key, not a secret, and the full token is never
     * derivable from it.
     */
    public function identityHash(): string
    {
        return substr(hash('sha256', $this->baseUrl . '|' . $this->apiToken), 0, 16);
    }
}

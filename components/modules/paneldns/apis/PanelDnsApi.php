<?php
/**
 * PanelDnsApi — cURL wrapper for the PanelDNS Reseller API (/api/v1).
 *
 * Used by the Blesta provisioning module to drive sub-client lifecycle.
 * Authenticates with a reseller Bearer token (`<id>|pdns_…`, a Sanctum personal access
 * token) from the reseller's Settings → API Tokens page. Scopes: sub_clients:read/write,
 * zones:read/write, records:read/write.
 *
 * Security:
 *   - Bearer token never logged (redacted to [REDACTED] in all payloads)
 *   - CURLOPT_IPRESOLVE_V4 forces IPv4 — SSRF guard (no IPv6 rebinding)
 *   - Private IP check on resolved primary_ip after each call
 *   - HTTP warning logged when base_url is plaintext http://
 */
class PanelDnsApi
{
    private string $baseUrl;
    private string $apiToken;
    private bool   $tlsVerify;
    private int    $timeout        = 15;
    private int    $connectTimeout = 5;

    /** Reference to the parent Module instance for $this->log() calls. */
    private ?object $module;

    public function __construct(string $baseUrl, string $apiToken, bool $tlsVerify = true, ?object $module = null)
    {
        $this->baseUrl  = rtrim($baseUrl, '/');
        $this->apiToken = $apiToken;
        $this->tlsVerify = $tlsVerify;
        $this->module   = $module;

        if (str_starts_with($this->baseUrl, 'http://')) {
            $this->log('WARNING', $this->baseUrl, [], 'API calls over plaintext HTTP — Bearer token transmitted unencrypted', '');
        }
    }

    // ── Credential check ──────────────────────────────────────────────────────

    /** GET /api/v1/licence-status — validate reseller credentials. */
    public function getLicenceStatus(): array
    {
        return $this->get('/api/v1/licence-status');
    }

    // ── Sub-client methods ────────────────────────────────────────────────────

    /**
     * POST /api/v1/sub-clients — create a sub-client under this reseller's org.
     *
     * @param array $data {name, email, password?, zone_limit?, max_records?}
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
     * Blesta service. No body is sent — in particular never a `user_email` or any other
     * Blesta client field, which the customer controls and Blesta never verifies.
     */
    public function mintSsoToken(int $id): array
    {
        return $this->post("/api/v1/sub-clients/{$id}/sso-token");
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
            // (No array_is_list(): the module supports PHP 8.0.)
            $data = $resp['data'];
            $rows = is_array($data) && array_keys($data) === array_keys(array_values($data)) ? $data : [];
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
        $ch      = curl_init();
        $headers = $this->requestHeaders();

        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER         => false,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => $this->connectTimeout,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_SSL_VERIFYPEER => $this->tlsVerify ? 1 : 0,
            CURLOPT_SSL_VERIFYHOST => $this->tlsVerify ? 2 : 0,
            CURLOPT_URL            => $url,
            CURLOPT_CUSTOMREQUEST  => strtoupper($method),
        ];

        if ($body !== null) {
            $opts[CURLOPT_POSTFIELDS] = json_encode($body, JSON_UNESCAPED_SLASHES);
            $headers[] = 'Content-Type: application/json';
        }
        $opts[CURLOPT_HTTPHEADER] = $headers;

        curl_setopt_array($ch, $opts);
        $raw       = curl_exec($ch);
        $status    = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $primaryIp = (string) curl_getinfo($ch, CURLINFO_PRIMARY_IP);
        $curlErr   = curl_error($ch);
        // PHP8-CURL-01: the handle is intentionally left to be freed by refcount. The
        // explicit close has had no effect since PHP 8.0 and is deprecated in PHP 8.5,
        // where it emits a deprecation notice on EVERY API call. WHMCS 8.7, HostBill and
        // Blesta 5 all require PHP 8, so no supported platform still needs it.

        $this->log($method, $url, $body, $status, $raw, $curlErr);

        if ($curlErr) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'cURL error: ' . $curlErr];
        }

        if ($primaryIp !== '' && self::isPrivateIp($primaryIp)) {
            return ['ok' => false, 'status' => 0, 'data' => null, 'error' => 'SSRF guard: target resolved to a private IP'];
        }

        $decoded = json_decode((string) ($raw ?: 'null'), true);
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
        }

        return [
            'ok'       => $ok,
            'status'   => $status,
            'data'     => $decoded !== null ? ($decoded['data'] ?? $decoded) : null,
            'error'    => $error,
            // Machine-readable failure reason (e.g. owner_email_exists, sso_refused_platform_admin).
            'reason'   => $ok ? null : (isset($decoded['reason']) ? (string) $decoded['reason'] : null),
            'errors'   => $ok ? null : (isset($decoded['errors']) && is_array($decoded['errors']) ? $decoded['errors'] : null),
            // DELETE-WARN-01: a 200 delete can carry a `warning` (the DNS server refused).
            'warning'  => $ok && isset($decoded['warning']) && is_string($decoded['warning']) ? $decoded['warning'] : null,
            // PAGE-01: list endpoints carry {page, per_page, total} here; getAllPages() reads it.
            'meta'     => isset($decoded['meta']) && is_array($decoded['meta']) ? $decoded['meta'] : null,
            'raw_body' => $raw,
        ];
    }

    /**
     * Log the API call via the parent module's log() method.
     * The Bearer token is never included in any logged payload.
     */
    private function log(
        string $method,
        string $url,
        ?array $body,
        int    $status   = 0,
        ?string $rawResp = null,
        ?string $curlErr = null
    ): void {
        if ($this->module === null || !method_exists($this->module, 'log')) {
            return;
        }

        $safeUrl  = $this->redactUrl($url);
        $safeBody = $this->redactBody($body ?? []);

        $response = [
            'status'     => $status,
            'body'       => substr((string) ($rawResp ?? ''), 0, 2048),
            'curl_error' => $curlErr,
        ];

        $this->module->log($safeUrl, serialize($safeBody), 'input', true);
        $this->module->log($safeUrl, serialize($response),  'output', $status >= 200 && $status < 300);
    }

    private function redactUrl(string $url): string
    {
        return preg_replace(
            '/([?&])(token|key|password|secret|api_key)=([^&]*)/i',
            '$1$2=[REDACTED]',
            $url
        );
    }

    private function redactBody(array $payload): array
    {
        $copy = $payload;
        foreach (['password', 'api_key', 'token', 'secret', 'authorization', 'api_token'] as $field) {
            if (isset($copy[$field])) {
                $copy[$field] = '[REDACTED]';
            }
        }
        foreach ($copy as $k => $v) {
            if (is_array($v)) {
                $copy[$k] = $this->redactBody($v);
            }
        }
        return $copy;
    }

    private static function isPrivateIp(string $ip): bool
    {
        $long = ip2long($ip);
        if ($long === false) {
            return true;
        }
        foreach ([
            ['10.0.0.0',    8],
            ['172.16.0.0',  12],
            ['192.168.0.0', 16],
            ['127.0.0.0',   8],
            ['169.254.0.0', 16],
            ['0.0.0.0',     8],
            ['100.64.0.0',  10],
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

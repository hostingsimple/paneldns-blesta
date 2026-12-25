<?php
/**
 * Tests of the module against stand-ins for Blesta (support/blesta.php) and PanelDNS
 * (support/fakes.php). No Composer, no Blesta, no network.
 *
 * Run: php tests/module-test.php [text in the test's name]   (exit code 0 = all passed)
 *
 * Not shipped: the release ZIP holds components/modules/paneldns/ only.
 */

declare(strict_types=1);

// An older module is only here to see it fail, not for its deprecations.
error_reporting(getenv("PANELDNS_MODULE_DIR") ? E_ALL & ~E_DEPRECATED : E_ALL);
set_error_handler(static function (int $level, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $level)) {
        return false; // silenced with @
    }
    throw new ErrorException($message, 0, $level, $file, $line);
});

// The folder under test. Another copy can be named, to see a test fail without its fix.
define('PANELDNS_MODULE_DIR', getenv('PANELDNS_MODULE_DIR') ?: dirname(__DIR__) . '/components/modules/paneldns');

require __DIR__ . '/support/blesta.php';
require __DIR__ . '/support/fakes.php';
require PANELDNS_MODULE_DIR . '/paneldns.php';

// The companion plugin, from the same copy when that has one.
define('PANELDNS_PLUGIN_DIR', getenv('PANELDNS_PLUGIN_DIR') ?: dirname(__DIR__) . '/plugins/paneldns_domains');
require PANELDNS_PLUGIN_DIR . '/paneldns_domains_plugin.php';

/** The module, with the two methods that end a request replaced. */
final class TestModule extends Paneldns
{
    protected function redirect(string $url): void
    {
        throw new Redirected($url);
    }

    protected function sendFile(string $filename, string $body): void
    {
        throw new FileSent($filename, $body);
    }

    public function logText(): string
    {
        return implode("\n", array_map(static fn (array $entry) => $entry['url'] . ' ' . $entry['data'], $this->testLog));
    }
}

final class Failed extends Exception
{
}

function ok(bool $condition, string $what): void
{
    if (!$condition) {
        throw new Failed($what);
    }
}

function same($expected, $actual, string $what): void
{
    ok($expected === $actual, $what . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
}

function has(string $needle, string $haystack, string $what = 'the text'): void
{
    ok(str_contains($haystack, $needle), "{$what} has no \"{$needle}\": " . mb_strimwidth(trim(strip_tags($haystack)), 0, 600, '…'));
}

function hasNot(string $needle, string $haystack, string $what = 'the text'): void
{
    ok(stripos($haystack, $needle) === false, "{$what} has \"{$needle}\"");
}

/** The values of one attribute, decoded as a browser does. */
function attributes(string $html, string $name): array
{
    preg_match_all('/\s' . $name . '="([^"]*)"/', $html, $found);
    return array_map(static fn (string $value) => html_entity_decode($value, ENT_QUOTES), $found[1]);
}

/** Every field a person fills in has a label. */
function labelled(string $html): void
{
    preg_match_all('/<label[^>]*\bfor="([^"]+)"/', $html, $labels);
    preg_match_all('/<(?:input|select|textarea)\b[^>]*>/', $html, $fields);
    foreach ($fields[0] as $field) {
        if (preg_match('/type="(hidden|submit)"/', $field) !== 1) {
            ok(preg_match('/\bid="([^"]+)"/', $field, $id) === 1 && in_array($id[1], $labels[1], true), "a label for {$field}");
        }
    }
}

/** A stored service field, or null. */
function field(object $service, string $key): ?string
{
    foreach ($service->fields as $field) {
        if ($field->key === $key) {
            return (string) $field->value;
        }
    }
    return null;
}

/** The value of a key in a returned [key, value, encrypted] list, or null. */
function value(?array $list, string $key)
{
    foreach ($list ?? [] as $item) {
        if ($item['key'] === $key) {
            return $item['value'];
        }
    }
    return null;
}

function service(int $id, array $fields, string $status = 'active', array $extra = []): object
{
    $list = [];
    foreach ($fields as $key => $value) {
        $list[] = (object) ['key' => $key, 'value' => $value, 'encrypted' => 0];
    }
    return (object) ($extra + ['id' => $id, 'client_id' => 5, 'module_row_id' => 1, 'status' => $status, 'date_canceled' => null, 'fields' => $list]);
}

function package(array $meta = [], array $extra = []): object
{
    return (object) ($extra + ['id' => 3, 'meta' => (object) $meta]);
}

function row(int $id = 1, array $meta = []): object
{
    return (object) ['id' => $id, 'module_id' => 9, 'meta' => (object) ($meta + [
        'name' => 'Main', 'base_url' => 'https://panel.example', 'api_token' => '7|SECRETTOKENVALUE',
        'ns1_hostname' => '', 'ns2_hostname' => '', 'ns3_hostname' => '', 'ns4_hostname' => '', 'soa_email' => '',
    ])];
}

/** The subscription check keeps its last answer in a file; each test starts without one. */
function forgetLicence(): void
{
    $key = 'paneldns-blesta-licence-' . (new TestApi('https://panel.example', row()->meta->api_token))->identityHash();
    @unlink(sys_get_temp_dir() . '/paneldns_blesta_cache/' . $key . '.json');
}

/** A module with one server, on a clean PanelDNS and Blesta. */
function module(?object $row = null): TestModule
{
    TestApi::reset();
    forgetLicence();
    $_SESSION = [];
    $_GET = $_POST = [];
    Language::$missing = [];
    Loader::$models = ['Services' => new FakeServices(), 'CronTasks' => new FakeCronTasks(), 'Clients' => new FakeClients(),
        'PackageOptions' => new FakePackageOptions(), 'Packages' => new FakePackages(), 'ModuleManager' => new FakeModuleManager()];
    Paneldns::$apiFactory = static fn (string $url, string $token, $module) => new TestApi($url, $token, $module);

    $module = new TestModule();
    $module->testRows = [$row ?? row()];
    $module->setModuleRow($module->testRows[0]);
    $module->setModule((object) ['id' => 9]);
    return $module;
}

function answers(array $answers): void
{
    TestApi::$answers = $answers + TestApi::$answers;
}

function data($data, array $more = []): array
{
    return [200, ['ok' => true, 'data' => $data] + $more];
}

function refused(int $status, string $error, array $more = []): array
{
    return [$status, ['ok' => false, 'error' => $error] + $more];
}

function token(array $changes = []): array
{
    return data($changes + [
        'name' => 'blesta', 'preset' => 'billing', 'org' => ['id' => 1, 'name' => 'Host', 'slug' => 'host'],
        'scopes' => ['sub_clients:read', 'sub_clients:write', 'zones:read', 'zones:write', 'records:read', 'records:write'],
        'restricted' => false, 'created_at' => '2026-12-01T00:00:00Z', 'expires_at' => '2027-12-01T00:00:00Z', 'days_left' => 340,
        'ip_restricted' => true, 'default_dns_server' => ['id' => 2, 'name' => 'Cluster'],
    ]);
}

const SUBSCRIBED = [200, ['ok' => true, 'data' => ['sub_status' => 'active', 'modules_unlocked' => ['blesta']]]];
const ZONE = ['id' => 70, 'name' => 'example.com', 'status' => 'active', 'provider_id' => 2, 'sub_client_id' => 44,
              'nameservers' => ['ns1.zone.example', 'ns2.zone.example']];
const RECORD = ['id' => 8, 'name' => 'www', 'type' => 'A', 'content' => '192.0.2.1', 'ttl' => 3600, 'priority' => null];

/** A PanelDNS that has sub-client 44 with one zone and the given records. */
function dnsAccount(array $records = [RECORD], array $zone = []): void
{
    $zone += ZONE;
    answers([
        'GET /api/v1/sub-clients/44/summary' => data([
            'sub_client' => ['id' => 44, 'name' => 'Ada', 'email' => 'a@customer.example', 'status' => 'active'],
            'usage' => ['zones' => 1, 'records' => count($records)], 'limits' => ['zones' => 5, 'records' => 100],
        ]),
        'GET /api/v1/zones'            => data([$zone], ['meta' => ['page' => 1, 'per_page' => 50, 'total' => 1]]),
        'GET /api/v1/zones/70'         => data($zone),
        'GET /api/v1/zones/70/records' => data($records, ['meta' => ['page' => 1, 'per_page' => 500, 'total' => count($records)]]),
        'GET /api/v1/zones/70/dnssec'  => data(['enabled' => false, 'ds_records' => [], 'disable_pending' => false]),
        'GET /api/v1/org/nameservers'  => data(['effective' => ['ns1.org.example', 'ns2.org.example']]),
    ]);
    foreach ($records as $record) {
        answers(['GET /api/v1/zones/70/records/' . $record['id'] => data($record)]);
    }
}

/** A page without the module's own style and script; any other one stays in, and is seen. */
function bare(string $page): string
{
    return str_replace([strstr(Paneldns::lookStart(), '<style>'), strstr(Paneldns::lookEnd(), '</div>', true)], '', $page);
}

/** Open a client-area page. */
function page(TestModule $module, array $query = [], ?object $package = null, ?object $service = null): string
{
    return bare($module->tabClientUsage($package ?? package(), $service ?? service(20, ['sub_client_id' => '44']), $query, []));
}

/**
 * Post a client-area form and give the page the customer ends on, following a redirect.
 */
function submit(TestModule $module, string $action, array $fields, ?object $package = null): string
{
    page($module, [], $package);
    $form = ['pdns_action' => $action, 'csrf' => $_SESSION['paneldns_csrf_20']] + $fields;
    try {
        return bare($module->tabClientUsage($package ?? package(), service(20, ['sub_client_id' => '44']), [], $form));
    } catch (Redirected $redirect) {
        ok(str_starts_with($redirect->getMessage(), '/client/services/manage/20/tabClientUsage/?'), 'redirects within the tab: ' . $redirect->getMessage());
        parse_str((string) parse_url($redirect->getMessage(), PHP_URL_QUERY), $query);
        return "[redirected]\n" . page($module, $query, $package);
    }
}

function clientModule(array $records = [RECORD], array $zone = [], ?object $row = null): TestModule
{
    $module = module($row);
    $module->base_uri = '/client/';
    dnsAccount($records, $zone);
    return $module;
}

$tests = [];
foreach (glob(__DIR__ . '/cases/*.php') as $file) {
    $tests += require $file;
}

$filter = $argv[1] ?? '';
$ran = $failures = 0;
echo 'PHP ' . PHP_VERSION . "\n"; // Also: output has started, so the module opens no session.
flush();
foreach ($tests as $name => $test) {
    if ($filter !== '' && stripos($name, $filter) === false) {
        continue;
    }
    $ran++;
    try {
        $test();
        // Blesta's own keys are not here.
        $missing = array_filter(Language::$missing, static fn (string $key) => !str_starts_with($key, 'AdminCompanyModules.'));
        same([], $missing, 'language keys that do not exist');
        echo "PASS {$name}\n";
    } catch (Throwable $e) {
        $failures++;
        echo "FAIL {$name}\n     " . ($e instanceof Failed ? '' : get_class($e) . ': ') . $e->getMessage()
            . ($e instanceof Failed ? '' : ' at ' . basename($e->getFile()) . ':' . $e->getLine()) . "\n";
    }
}

forgetLicence();
echo "\n{$ran} tests, {$failures} failed.\n";
exit($ran > 0 && $failures === 0 ? 0 : 1);

<?php
/**
 * UA-VERSION-01 (3.2.4): the User-Agent sends the version declared in config.json.
 *
 * Standalone, no Composer and no Blesta: PanelDnsApi.php loads on its own.
 * Run: php tests/user-agent-test.php   (exit code 0 = all passed)
 *
 * Not shipped: the release ZIP holds components/modules/paneldns/ only.
 */

$root = dirname(__DIR__);
require $root . '/components/modules/paneldns/apis/PanelDnsApi.php';

$failures = 0;
$check = function (string $name, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $detail === '' ? '' : " — {$detail}") . "\n";
    if (!$ok) $failures++;
};

$config  = json_decode((string) file_get_contents($root . '/components/modules/paneldns/config.json'), true);
$version = (string) ($config['version'] ?? '');
$expect  = 'paneldns-blesta/' . $version;

$check('config.json declares a release version', preg_match('/^\d+\.\d+\.\d+$/', $version) === 1, var_export($version, true));
$check('userAgent() is paneldns-blesta/<config.json version>', PanelDnsApi::userAgent() === $expect, PanelDnsApi::userAgent());

// The header request() actually sends.
$api     = new PanelDnsApi('https://paneldns.example', 'token');
$headers = (fn () => $this->requestHeaders())->call($api);
$check('the request sends that User-Agent', in_array('User-Agent: ' . $expect, $headers, true), implode(' | ', $headers));

// PanelDNS 3.178.2+: App\Services\Marketing\ApiClients::CLIENTS['blesta'].
$check("PanelDNS's blesta pattern matches it", preg_match('#^paneldns-blesta/#i', PanelDnsApi::userAgent()) === 1);

$src = (string) file_get_contents($root . '/components/modules/paneldns/apis/PanelDnsApi.php');
$check('no literal version in the User-Agent', preg_match('#paneldns-blesta/\d#', $src) === 0);
$check('request() takes its headers from requestHeaders()', str_contains($src, '$headers = $this->requestHeaders();'));

$top = preg_match('/^## \[(\d+\.\d+\.\d+)\]/m', (string) file_get_contents($root . '/CHANGELOG.md'), $m) ? $m[1] : null;
$check('the top CHANGELOG entry is the config.json version', $top === $version, var_export($top, true));

echo $failures === 0 ? "\nAll passed.\n" : "\n{$failures} failed.\n";
exit($failures === 0 ? 0 : 1);

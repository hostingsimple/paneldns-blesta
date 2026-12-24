<?php
/**
 * Builds the release ZIP and checks what is in it.
 *
 * The commands are read out of .github/workflows/release.yml, so this tests the ZIP a
 * release would publish. They run in a temporary folder, which is removed at the end.
 *
 * Run: php tests/zip-test.php   (needs bash, zip and PHP's zip extension; exit code 0 = passed)
 */

declare(strict_types=1);

$root     = dirname(__DIR__);
$failures = 0;
$check    = static function (string $name, bool $ok, string $detail = '') use (&$failures): void {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . ($ok || $detail === '' ? '' : " - {$detail}") . "\n";
    $failures += $ok ? 0 : 1;
};

/** The files under a folder, as paths relative to it. */
$files = static function (string $dir): array {
    $found = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
        $found[] = str_replace('\\', '/', substr($file->getPathname(), strlen($dir) + 1));
    }
    sort($found);
    return $found;
};

$module  = 'components/modules/paneldns';
$plugin  = 'plugins/paneldns_domains';
$version = (string) json_decode((string) file_get_contents("{$root}/{$module}/config.json"), true)['version'];

// A release: the tag is the version (v3.3.0, or v3.3.0-rc1 before it).
if (getenv('GITHUB_REF_TYPE') === 'tag') {
    $tag = (string) getenv('GITHUB_REF_NAME');
    $check('the tag is the config.json version', preg_replace('/-.*$/', '', $tag) === "v{$version}", "{$tag} and {$version}");
}

$workflow = str_replace("\r\n", "\n", (string) file_get_contents("{$root}/.github/workflows/release.yml"));
if (preg_match('/- name: Build release ZIP\n +run: \|\n((?:          .*\n|\n)+)/', $workflow, $step) !== 1) {
    echo "FAIL release.yml has no \"Build release ZIP\" step\n";
    exit(1);
}
$script = str_replace('${{ steps.version.outputs.VERSION }}', $version, (string) preg_replace('/^          /m', '', $step[1]));
$check('the build step needs nothing else from the workflow', !str_contains($script, '${{'));

$work = sys_get_temp_dir() . '/paneldns-zip-' . bin2hex(random_bytes(4));
mkdir($work);
try {
    // Only what a checkout has: the module, the plugin and the two documents.
    $expected = ['CHANGELOG.md', 'README.md'];
    foreach ([$module, $plugin] as $dir) {
        array_push($expected, ...array_map(static fn ($f) => "{$dir}/{$f}", $files("{$root}/{$dir}")));
    }
    sort($expected);
    foreach ($expected as $file) {
        @mkdir(dirname("{$work}/{$file}"), 0777, true);
        copy("{$root}/{$file}", "{$work}/{$file}");
    }
    file_put_contents("{$work}/build.sh", $script);
    $process = proc_open(['bash', '-e', 'build.sh'], [1 => ['file', "{$work}/build.log", 'w'], 2 => ['redirect', 1]], $pipes, $work);
    $exit    = is_resource($process) ? proc_close($process) : 1;
    $check('the build step works', $exit === 0, trim((string) file_get_contents("{$work}/build.log")));

    $zip  = new ZipArchive();
    $name = "paneldns-blesta-v{$version}.zip";
    if ($zip->open("{$work}/{$name}") !== true) {
        $check("{$name} was built", false);
    } else {
        $entries = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $entry = (string) $zip->getNameIndex($i);
            if (!str_ends_with($entry, '/')) {
                $entries[] = $entry;
            }
        }
        sort($entries);
        $check('it holds every module and plugin file at its install path, the two documents and nothing else', $entries === $expected,
            'missing: ' . implode(', ', array_diff($expected, $entries)) . '; extra: ' . implode(', ', array_diff($entries, $expected)));

        $config = json_decode((string) $zip->getFromName("{$module}/config.json"), true);
        $check('its config.json has the version of its name', ($config['version'] ?? null) === $version);

        // What Blesta loads by name.
        $needed = ['paneldns.php', 'config.json', 'language/en_us/paneldns.php', 'config/paneldns.php', 'apis/PanelDnsApi.php', 'apis/PanelDnsLicenceCheck.php'];
        preg_match_all('/(?:moduleView|clientView)\(\'(\w+)\'/', (string) $zip->getFromName("{$module}/paneldns.php"), $views);
        foreach (array_unique($views[1]) as $view) {
            $needed[] = "views/default/{$view}.pdt";
        }
        $needed = array_map(static fn ($file) => "{$module}/{$file}", $needed);
        array_push($needed, "{$plugin}/paneldns_domains_plugin.php", "{$plugin}/config.json", "{$plugin}/language/en_us/paneldns_domains_plugin.php");
        $missing = array_filter($needed, static fn ($file) => $zip->locateName($file) === false);
        $check(count($needed) . ' files Blesta and the module load are in it', $missing === [] && count($views[1]) > 5, implode(', ', $missing));
        $zip->close();
    }
} finally {
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($work, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($work);
}

echo $failures === 0 ? "\nAll passed.\n" : "\n{$failures} failed.\n";
exit($failures === 0 ? 0 : 1);

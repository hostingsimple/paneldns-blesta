<?php

/** Every PHP file and view of the module, path => source. */
$sources = static function (): array {
    $files = [];
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator(PANELDNS_MODULE_DIR, FilesystemIterator::SKIP_DOTS)) as $file) {
        if (in_array($file->getExtension(), ['php', 'pdt'], true)) {
            $files[$file->getPathname()] = (string) file_get_contents($file->getPathname());
        }
    }
    return $files;
};

return [
    'config.json has what Blesta reads, and its files and texts exist' => function () {
        module();
        $config = json_decode((string) file_get_contents(PANELDNS_MODULE_DIR . '/config.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach (['name', 'description'] as $key) {
            ok(isset(Language::$text[$config[$key]]), "{$key} is a language key");
        }
        foreach (['row', 'rows', 'group'] as $key) {
            ok(isset(Language::$text[$config['module'][$key]]), "module.{$key} is a language key");
        }
        foreach ($config['logo'] as $logo) {
            ok(is_file(PANELDNS_MODULE_DIR . '/' . $logo), "{$logo} exists");
        }
        ok(str_starts_with($config['icon'], 'bi bi-'), 'icon');
        same('a@customer.example', module()->getServiceName(service(20, ['sub_client_email' => 'a@customer.example'])), 'service label');
        same(['module', 'package', 'service'], array_keys($config['email_tags']), 'email tags');
    },

    'every language key in the code exists' => function () use ($sources) {
        module();
        $checked = 0;
        foreach ($sources() as $path => $source) {
            preg_match_all('/(?:->_\(|Language::_\()[^\'")]*\'(paneldns\.[^\']+[^.\'_])\'/', $source, $full);
            preg_match_all('/\$this->t\((?:[^\'";]*\?\s*)?\'([^\']+[^.\'_])\'/', $source, $short);
            foreach (array_merge($full[1], array_map(static fn ($key) => 'paneldns.' . $key, $short[1])) as $key) {
                $checked++;
                ok(isset(Language::$text[$key]), basename($path) . " uses {$key}");
            }
        }
        ok($checked > 150, "keys checked: {$checked}");
    },

    'no text a customer reads names PanelDNS' => function () {
        module();
        $checked = 0;
        foreach (Language::$text as $key => $text) {
            if (preg_match('/^paneldns\.(dns|client_usage)\.|^paneldns\.(tab_client_usage|service_fields\.sub_client_email(_client_note)?)$/', $key) === 1) {
                $checked++;
                ok(preg_match('/paneldns|sub-client|reseller|\bAPI\b/i', $text) !== 1, "{$key}: {$text}");
            }
        }
        ok($checked > 100, "texts checked: {$checked}");
    },

    'no file starts with a byte order mark or prints before its opening tag' => function () use ($sources) {
        foreach ($sources() as $path => $source) {
            ok(str_starts_with($source, '<?php'), basename($path));
        }
    },
];

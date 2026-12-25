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
            preg_match_all('/\$say\((?:[^\'";]*\?\s*)?\'([^\']+[^.\'_])\'/', $source, $said);
            foreach (array_merge($full[1], array_map(static fn ($key) => 'paneldns.' . $key, array_merge($short[1], $said[1]))) as $key) {
                $checked++;
                ok(isset(Language::$text[$key]), basename($path) . " uses {$key}");
            }
        }
        ok($checked > 150, "keys checked: {$checked}");
    },

    'every language has the same texts with the same placeholders' => function () {
        $load = static function (string $dir, string $locale, string $file): array {
            Language::$text = [];
            Language::loadLang($file, $locale, $dir . '/language/');
            return Language::$text;
        };
        foreach ([[PANELDNS_MODULE_DIR, 'paneldns'], [PANELDNS_PLUGIN_DIR, 'paneldns_domains_plugin']] as [$dir, $file]) {
            $locales = array_map('basename', glob("{$dir}/language/*", GLOB_ONLYDIR));
            same(['de_de', 'en_us', 'es_es', 'fr_fr', 'pt_br', 'pt_pt'], $locales, "languages of {$file}");
            $placeholders = static function (string $text): array {
                preg_match_all('/%(?:\d+\$)?[a-z]|\{\w+\}/i', $text, $found);
                sort($found[0]);
                return $found[0];
            };
            $english = $load($dir, 'en_us', $file);
            foreach ($locales as $locale) {
                $texts = $load($dir, $locale, $file);
                same([], array_keys(array_diff_key($english, $texts)), "missing in {$locale}");
                same([], array_keys(array_diff_key($texts, $english)), "only in {$locale}");
                foreach ($texts as $key => $text) {
                    ok(trim($text) !== '', "{$locale} {$key} is empty");
                    same($placeholders($english[$key]), $placeholders($text), "{$locale} {$key}");
                }
            }
        }
    },

    'the pages work in every language' => function () {
        foreach (['de_de', 'es_es', 'fr_fr', 'pt_br', 'pt_pt'] as $locale) {
            $module = clientModule();
            Language::loadLang('paneldns', $locale, PANELDNS_MODULE_DIR . '/language/');
            foreach ([[], ['pdns' => 'zones'], ['pdns' => 'records', 'zone_id' => 70, 'type' => 'NAPTR'], ['pdns' => 'zone-create'], ['pdns' => 'zone-import']] as $query) {
                $page = page($module, $query);
                labelled($page);
                hasNot('PanelDNS', $page, $locale);
                hasNot('%1$', $page, $locale);
            }
        }
        same([], Language::$missing, 'missing texts');
    },

    'no text is written into a view' => function () {
        foreach (glob(PANELDNS_MODULE_DIR . '/views/default/*.pdt') as $view) {
            $source = preg_replace(['/<\?php.*?(\?>|\z)/s', '/<(style|script)\b.*?<\/\1>/s', '/<!--.*?-->/s', '/<[^>]*>/s', '/&\w+;/'], ' ', (string) file_get_contents($view));
            ok(preg_match('/[a-z]{2,}/i', $source, $found) !== 1, basename($view) . ': ' . ($found[0] ?? ''));
        }
    },

    'no text a customer reads names PanelDNS' => function () {
        $checked = 0;
        $texts   = [];
        foreach (glob(PANELDNS_MODULE_DIR . '/language/*', GLOB_ONLYDIR) as $dir) {
            Language::loadLang('paneldns', basename($dir), PANELDNS_MODULE_DIR . '/language/');
            foreach (Language::$text as $key => $text) {
                $texts[] = [$key, $text];
            }
        }
        foreach ($texts as [$key, $text]) {
            if (preg_match('/^paneldns\.(dns|client_usage)\.|^paneldns\.(tab_client_usage|service_fields\.sub_client_email(_client_note)?)$/', $key) === 1) {
                $checked++;
                ok(preg_match('/paneldns|sub-client|subcliente|sous-client|unterkunde|reseller|revend|\bAPI\b/i', $text) !== 1, "{$key}: {$text}");
            }
        }
        ok($checked > 1000, "texts checked: {$checked}");
    },

    'no file starts with a byte order mark or prints before its opening tag' => function () use ($sources) {
        foreach ($sources() as $path => $source) {
            ok(str_starts_with($source, '<?php'), basename($path));
        }
    },
];

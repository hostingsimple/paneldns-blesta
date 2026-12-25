<?php

/** The buttons of a page, in order: the class and the words of each link or button with "btn". */
$buttons = static function (string $page): array {
    preg_match_all('/<(a|button)\b[^>]*class="btn ([^"]*)"[^>]*>(.*?)<\/\1>/s', $page, $found, PREG_SET_ORDER);
    return array_map(static fn (array $one): array => [strtok($one[2], ' '), trim(html_entity_decode(strip_tags($one[3])))], $found);
};
$second = ['id' => 71, 'name' => 'second.example'] + ZONE;
$zones  = static fn (int $count): array => ['GET /api/v1/zones' => data(
    array_map(static fn (int $n): array => ['id' => 69 + $n, 'name' => "z{$n}.example"] + ZONE, range(1, $count)),
    ['meta' => ['page' => 1, 'per_page' => 50, 'total' => $count]]
)];
$account = static fn (string $status, int $used = 1): array => ['GET /api/v1/sub-clients/44/summary' => data([
    'sub_client' => ['id' => 44, 'name' => 'Ada', 'email' => 'a@customer.example', 'status' => $status],
    'usage' => ['zones' => $used, 'records' => 3], 'limits' => ['zones' => 5, 'records' => 100],
])];
$records = static fn (TestModule $module, array $query = []): string => page($module, ['pdns' => 'records', 'zone_id' => 70] + $query);

return [
    // ── The DNS control panel first, Quick edit second ─────────────────────────────

    'the overview offers the DNS control panel first and Quick edit second' => function () use ($buttons) {
        $found = $buttons(page(clientModule()));
        same([['btn-primary', 'Open DNS control panel'], ['btn-default', 'Quick edit']], array_slice($found, 0, 2), 'buttons');
        same(1, count(array_filter($found, static fn (array $one): bool => $one[0] === 'btn-primary')), 'main buttons');
    },

    'the main button of every page opens the portal, at the zone the page is about' => function () use ($buttons) {
        $module = clientModule();
        foreach ([['zones', null], ['zone-create', null], ['zone-import', null], ['records', 70], ['nameservers', 70], ['zone-delete', 70]] as [$name, $zone]) {
            $page = page($module, ['pdns' => $name] + ($zone !== null ? ['zone_id' => $zone] : []));
            same(['btn-primary', $zone !== null ? 'Open in DNS control panel' : 'Open DNS control panel'], $buttons($page)[0], $name);
            preg_match('/<form\b[^>]*>.*?<\/form>/s', $page, $form);
            has('do-open-portal', $form[0], $name);
            has('method="post"', $form[0], $name);
            has('name="csrf"', $form[0], $name);
            same($zone !== null, str_contains($form[0], 'name="zone_id" value="70"'), "{$name}: the zone is sent");
        }
    },

    'the menu names the pages here Quick edit, after the overview' => function () {
        preg_match('/<nav\b.*?<\/nav>/s', page(clientModule(), ['pdns' => 'zones']), $nav);
        preg_match_all('/<a\b[^>]*>(.*?)<\/a>/s', $nav[0], $links);
        same(['Overview', 'Quick edit', 'Import'], array_map(static fn (string $link): string => trim(strip_tags($link)), $links[1]), 'menu');
        same(1, substr_count($nav[0], 'aria-current="page"'), 'current pages');
    },

    'when the portal does not open, Quick edit is the way on' => function () use ($buttons) {
        $module = clientModule();
        answers(['POST /api/v1/sub-clients/44/sso-token' => refused(500, 'Oops')]);
        $page = submit($module, 'do-open-portal', []);
        has('role="alert"', $page);
        has('Quick edit', $page);
        has(' href="/client/services/manage/20/tabClientUsage/?pdns=zones"', $page);
        same([['btn-primary', 'Quick edit'], ['btn-default', 'Try Again']], $buttons($page), 'buttons');

        $page = submit($module, 'do-open-portal', ['zone_id' => '70']);
        has('change example.com here', $page);
        has('?pdns=records&amp;zone_id=70', $page);
        same(2, substr_count($page, 'name="zone_id" value="70"') + substr_count($page, 'pdns_action" value="do-open-portal"'), 'trying again opens the same zone');
        hasNot('PanelDNS', $page);
    },

    // ── Each state of the service ───────────────────────────────────────────

    'a suspended account has no button to a portal that would refuse it' => function () use ($account) {
        $module = clientModule();
        answers($account('suspended'));
        $page = page($module);
        has('data-s="bad">Suspended', $page);
        has('contact support', $page);
        hasNot('do-open-portal', $page);
        has('Quick edit', $page);
    },

    'an active account shows its state as a word' => function () {
        has('data-s="ok">Active', page(clientModule()));
    },

    'an account that is not set up offers nothing that cannot work' => function () {
        $page = page(clientModule(), [], null, service(20, ['sub_client_id' => '']));
        has('not set up yet', $page);
        foreach (['<a ', '<form', 'btn'] as $control) {
            hasNot($control, $page);
        }
    },

    'a full account is told so, and is not offered another zone' => function () use ($account, $zones) {
        $module = clientModule();
        answers($account('active', 5) + $zones(5));
        $page = page($module, ['pdns' => 'zones']);
        has('all your zones (5 of 5)', $page);
        hasNot('pdns=zone-create', $page);
        $page = page($module, ['pdns' => 'zone-create']);
        has('all your zones (5 of 5)', $page);
        hasNot('do-zone-create', $page);

        answers($account('active', 4) + $zones(4));
        $page = page(clientModule(), ['pdns' => 'zones']);
        has('pdns=zone-create', $page);
    },

    'a zone says what its state means' => function () use ($records) {
        foreach ([
            [['provider_id' => null], 'Not live yet', 'do not point your domain here'],
            [['status' => 'suspended'], 'Suspended', 'may not work'],
            [['status' => 'pending'], null, 'still being set up'],
        ] as [$changes, $word, $note]) {
            $page = $records(clientModule([RECORD], $changes));
            has($note, $page);
            if ($word !== null) {
                has($word, $page);
            }
            hasNot('Works once', $page);
        }
        hasNot('dnsm-line" data-s="warn"', $records(clientModule()), 'an active zone');
    },

    // ── Faults that were fixed ──────────────────────────────────────────────

    'the nameservers come after the records, as steps in order' => function () {
        foreach ([[[], 'ns1.org.example'], [['pdns' => 'nameservers', 'zone_id' => 70], 'ns1.zone.example']] as [$query, $server]) {
            $page = page(clientModule(), $query);
            preg_match('/<ol\b[^>]*dnsm-steps.*?<\/ol>/s', $page, $steps);
            $at = array_map(static fn (string $text) => strpos($steps[0] ?? '', $text), ['First add the records', $server, 'up to two days']);
            ok(!in_array(false, $at, true), 'every step is there');
            ok($at[0] < $at[1] && $at[1] < $at[2], 'in order');
        }
    },

    'every record type is explained' => function () use ($records) {
        $module = clientModule();
        preg_match_all('/[?&;]type=([A-Z]+)#pdns-record/', $records($module), $types);
        ok(count($types[1]) >= 14, 'types: ' . implode(' ', $types[1]));
        foreach ($types[1] as $type) {
            $page = $records($module, ['type' => $type]);
            preg_match('/<p><strong>' . $type . ':<\/strong> ([^<]+)<\/p>/', $page, $found);
            ok(strlen($found[1] ?? '') > 20, "{$type} is explained");
            has('<details open>', $page, 'the page of a type, with its form,');
        }
    },

    'the form to add a record is behind a button until it is needed' => function () use ($records) {
        $module = clientModule();
        $page   = $records($module);
        has('<details>', $page);
        hasNot('<details open>', $page);
        ok(strpos($page, 'Add a Record') < strpos($page, '<table'), 'the button is above the records');
        has('<details open>', $records($module, ['edit' => 8]));
        has('<details open>', submit($module, 'do-record-create', ['zone_id' => '70', 'type' => 'A', 'name' => 'x', 'content' => 'wrong', 'ttl' => '3600']));
    },

    'a wrong value is marked, and its message is next to it' => function () {
        $module = clientModule();
        $wrong  = static function (string $page, string $id, string $field): void {
            preg_match('/<(?:input|select|textarea)\b[^>]*\bid="' . $id . '"[^>]*>/', $page, $tag);
            has('aria-invalid="true"', $tag[0] ?? '', $id);
            ok(preg_match('/aria-describedby="[^"]*pdns_wrong_' . $field . '[ "]/', $tag[0]) === 1, "{$id} names its message");
            has('id="pdns_wrong_' . $field . '"', $page);
            same(1, substr_count($page, 'aria-invalid'), "{$id}: fields marked");
        };
        $record = ['zone_id' => '70', 'type' => 'A', 'name' => 'x', 'content' => '192.0.2.1', 'ttl' => '3600'];
        $wrong(submit($module, 'do-record-create', ['content' => 'not-an-address'] + $record), 'pdns_record_content', 'content');
        $wrong(submit($module, 'do-record-create', ['ttl' => '1'] + $record), 'pdns_record_ttl', 'ttl');
        $wrong(submit($module, 'do-zone-import', ['zone_id' => '70', 'bind_text' => 'www A 192.0.2.1']), 'pdns_import_confirm', 'import_confirm');
        same([], TestApi::bodies('POST /api/v1/zones/70/records'), 'records sent');
    },

    'an import says what it can replace, offers a copy, and needs a tick' => function () {
        $module = clientModule();
        answers(['POST /api/v1/zones/70/import' => data([])]);
        $page = page($module, ['pdns' => 'zone-import', 'zone_id' => 70]);
        $at   = array_map(static fn (string $text) => strpos($page, $text), ['can replace the records', 'pdns=zone-export&amp;zone_id=70', 'name="import_confirm"', 'Import Records']);
        ok(!in_array(false, $at, true), 'warning, copy, tick and button');
        ok($at[0] < $at[1] && $at[1] < $at[2] && $at[2] < $at[3], 'in that order');

        $page = submit($module, 'do-zone-import', ['zone_id' => '70', 'bind_text' => 'typed IN A 192.0.2.1']);
        has('Nothing was changed', $page);
        has('typed IN A 192.0.2.1', $page);
        same([], TestApi::bodies('POST /api/v1/zones/70/import'), 'imports without the tick');
        has('Zone file imported.', submit($module, 'do-zone-import', ['zone_id' => '70', 'import_confirm' => '1', 'bind_text' => 'typed IN A 192.0.2.1']));
    },

    'a delete button leads to a page that names what goes, and deletes nothing itself' => function () use ($records) {
        $module = clientModule();
        answers(['DELETE /api/v1/zones/70/records/8' => data([]), 'DELETE /api/v1/zones/70' => data([])]);
        has('?pdns=record-delete&amp;zone_id=70&amp;record=8', $records($module));
        has('?pdns=zone-delete&amp;zone_id=70', page($module, ['pdns' => 'zones']));

        TestApi::$sent = [];
        $page = page($module, ['pdns' => 'record-delete', 'zone_id' => 70, 'record' => 8]);
        foreach (['www', '192.0.2.1', 'btn-danger', 'value="do-record-delete"', 'name="record_id" value="8"', 'Cancel'] as $part) {
            has($part, $page);
        }
        $page = page($module, ['pdns' => 'zone-delete', 'zone_id' => 70]);
        foreach (['example.com', 'cannot be undone', 'pdns=zone-export', 'value="do-zone-delete"'] as $part) {
            has($part, $page);
        }
        same([], array_filter(TestApi::$sent, static fn (array $one): bool => $one['method'] !== 'GET'), 'changes made by opening the pages');
        foreach ([$records($module), page($module, ['pdns' => 'zones'])] as $list) {
            hasNot('btn-danger', $list, 'a list');
            hasNot('confirm(', $list, 'a list');
        }
    },

    'a record that is protected, missing or another customer\'s has no delete page' => function () {
        $module = clientModule([['type' => 'SOA'] + RECORD]);
        foreach ([8, 9, 0] as $id) {
            hasNot('btn-danger', page($module, ['pdns' => 'record-delete', 'zone_id' => 70, 'record' => $id]), "record {$id}");
        }
        $module = clientModule([RECORD], ['sub_client_id' => 45]);
        foreach (['record-delete', 'zone-delete', 'redirect-delete', 'nameservers'] as $name) {
            $page = page($module, ['pdns' => $name, 'zone_id' => 70, 'record' => 8, 'redirect' => 5]);
            hasNot('btn-danger', $page, $name);
            has('could not be found', $page, $name);
            hasNot('dnsm-tabs', $page, $name);
        }
    },

    'staff see the tab\'s name' => function () {
        same(['tabAdminActions' => 'PanelDNS'], module()->getAdminTabs(package()), 'tabs');
    },

    'staff see one card with the account, its use and its zones' => function () use ($buttons) {
        $module = clientModule();
        $module->base_uri = '/admin/';
        $page = bare($module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), [], []));
        same(['btn-primary', 'Open in PanelDNS'], $buttons($page)[0], 'the main button');
        has('https://panel.example/clients/44', $page);
        foreach (['data-s="ok">Active', '1 of 5', 'a@customer.example', 'https://panel.example/zones/70', '?pdns_zone=70'] as $part) {
            has($part, $page);
        }
    },

    // ── The look itself ─────────────────────────────────────────────────────

    'the style reaches only the module\'s own pages' => function () {
        $css = (string) file_get_contents(PANELDNS_MODULE_DIR . '/views/default/css/dns.css');
        $css = preg_replace(['~/\*.*?\*/~s', '~url\("[^"]*"\)~'], '', $css);
        same(substr_count($css, '{'), substr_count($css, '}'), 'braces');
        preg_match_all('/(?:^|[{};])\s*([^{};@]+)\{/', $css, $rules);
        ok(count($rules[1]) > 100, 'rules: ' . count($rules[1]));
        foreach ($rules[1] as $selectors) {
            // A comma inside :is() or :not() does not start another selector.
            foreach (preg_split('/,(?![^(]*\))/', $selectors) as $selector) {
                $selector = trim($selector);
                ok(preg_match('/\.dnsm|^(from|to|\d+%)$/', $selector) === 1, "the rule \"{$selector}\"");
            }
        }
    },

    'a page loads nothing from another website' => function () {
        $module = clientModule();
        foreach ([[], ['pdns' => 'records', 'zone_id' => 70], ['pdns' => 'nameservers', 'zone_id' => 70]] as $query) {
            $page = $module->tabClientUsage(package(), service(20, ['sub_client_id' => '44']), $query, []);
            ok(str_starts_with($page, '<div class="dnsm"><style>'), 'the page has its style');
            $page = str_replace('http://www.w3.org/2000/svg', '', $page);
            foreach (['http://', 'https://', '@import', ' src=', '<link', '<iframe', 'fetch(', 'XMLHttpRequest'] as $load) {
                hasNot($load, $page);
            }
            hasNot('PanelDNS', $page);
        }
    },

    'on a phone every cell of a list has its name or needs none' => function () use ($second) {
        $module = clientModule();
        answers(['GET /api/v1/zones' => data([ZONE, $second], ['meta' => ['page' => 1, 'per_page' => 50, 'total' => 2]])]);
        $pages = [page($module, ['pdns' => 'zones']), page($module, ['pdns' => 'records', 'zone_id' => 70])];
        answers(['GET /api/v1/zones/70/records' => data([['comment' => 'Kept'] + RECORD], ['meta' => ['page' => 1, 'per_page' => 500, 'total' => 1]])]);
        $module->base_uri = '/admin/';
        $pages[] = bare($module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), ['pdns_zone' => 70], []));
        foreach ($pages as $page) {
            preg_match_all('/<td\b[^>]*>/', $page, $cells);
            ok($cells[0] !== [], 'cells');
            foreach ($cells[0] as $cell) {
                ok(preg_match('/data-plain|data-label="[^"]+"|dnsm-actions-cell/', $cell) === 1, "the cell {$cell}");
            }
        }
    },
];

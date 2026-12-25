<?php

$notLive = ['provider_id' => null];

return [
    'the overview shows the account in the customer\'s own words' => function () {
        $module = clientModule([RECORD], ['status' => 'suspended']);
        $page   = page($module);
        has('1 of 5', $page);
        has('ns1.org.example', $page);
        has('Zones that need attention', $page);
        labelled($page);
    },

    'every link and form has the tab\'s own address' => function () {
        $module = clientModule();
        foreach ([[], ['pdns' => 'zones'], ['pdns' => 'records', 'zone_id' => 70], ['pdns' => 'zone-create'], ['pdns' => 'zone-import']] as $query) {
            $page = page($module, $query);
            preg_match_all('/<(?:a|form)\b[^>]*\b(?:href|action)="([^"]*)"/', $page, $found);
            ok(count($found[1]) >= 5, 'links found');
            foreach ($found[1] as $url) {
                ok(str_starts_with($url, '/client/services/manage/20/tabClientUsage/'), "address {$url}");
            }
            // A search changes nothing, so its form has no token, which would end up in the address.
            $changing = substr_count($page, '<form') - substr_count($page, '<form method="get"');
            same($changing, substr_count($page, 'name="_csrf_token"'), 'forms made by Blesta\'s Form helper');
            labelled($page);
        }
    },

    'a successful action redirects, so a reload does not repeat it' => function () {
        $module = clientModule();
        answers(['POST /api/v1/zones/70/records' => [201, ['ok' => true, 'data' => RECORD]]]);
        $page = submit($module, 'do-record-create', ['zone_id' => '70', 'type' => 'A', 'name' => 'www', 'content' => '192.0.2.1', 'ttl' => '3600']);
        has('[redirected]', $page);
        has('Record added.', $page);
        hasNot('Record added.', page($module, ['pdns' => 'records', 'zone_id' => 70]), 'the next page');
    },

    'a failed action keeps what was typed' => function () {
        $module = clientModule();
        answers(['POST /api/v1/zones/70/records' => refused(422, 'The content is not a valid IPv4 address.')]);
        $page = submit($module, 'do-record-create', ['zone_id' => '70', 'type' => 'MX', 'name' => 'typed-name', 'content' => 'typed.example', 'ttl' => '7200', 'priority' => '15']);
        hasNot('[redirected]', $page);
        has('not a valid IPv4 address', $page);
        foreach (['value="typed-name"', 'value="typed.example"', 'value="7200"', 'value="15"', 'name="type" value="MX"'] as $typed) {
            has($typed, $page);
        }
    },

    'a form without this page\'s token changes nothing' => function () {
        $module = clientModule();
        page($module);
        TestApi::$sent = [];
        $page = $module->tabClientUsage(package(), service(20, ['sub_client_id' => '44']), [], ['pdns_action' => 'do-zone-delete', 'zone_id' => '70', 'csrf' => 'wrong']);
        has('nothing was changed', $page);
        same([], TestApi::$sent, 'requests');
    },

    'a new zone goes on the default DNS server, or on the package\'s' => function () {
        foreach ([[[], ['name' => 'new.example', 'sub_client_id' => 44]], [['dns_server_id' => '3'], ['name' => 'new.example', 'sub_client_id' => 44, 'provider_id' => 3]]] as [$meta, $sent]) {
            $module = clientModule();
            answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => ZONE]]]);
            $page = submit($module, 'do-zone-create', ['zone_name' => 'new.example'], package($meta));
            same([$sent], TestApi::bodies('POST /api/v1/zones'), 'sent');
            has('Zone new.example added.', $page);
        }
    },

    'a zone on no DNS server is not called live, and staff are told' => function () use ($notLive) {
        $module = clientModule([RECORD], $notLive);
        answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => $notLive + ZONE, 'warning' => 'No DNS server in PanelDNS.']]]);
        $page = submit($module, 'do-zone-create', ['zone_name' => 'example.com']);
        has('not live yet', $page);
        hasNot('Zone example.com added', $page);
        hasNot('PanelDNS', $page);
        hasNot('ns1.zone.example', $page, 'the page of a zone that is not live');
        has('created on no DNS server', $module->logText());
        has('Not live yet', page($module, ['pdns' => 'zones']));
        $admin = $module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), [], []);
        has('Zones on no DNS server, so not live: 1', $admin);
    },

    'a zone that lost some template records says so' => function () {
        $module = clientModule();
        answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => ZONE, 'warnings' => ['MX refused by provider']]]]);
        $page = submit($module, 'do-zone-create', ['zone_name' => 'example.com']);
        has('some of its standard records are missing', $page);
        hasNot('provider', $page);
    },

    'the customer never sees PanelDNS or the reseller\'s business' => function () {
        foreach ([
            [422, 'You have reached your plan limit of 10 zones. Upgrade at https://panel.example/billing'],
            [403, 'Your PanelDNS subscription has lapsed.'],
            [401, 'Unauthenticated.'],
            [500, 'SQLSTATE[HY000] server gone'],
            [422, 'The provider refused the record: API token invalid'],
        ] as [$status, $error]) {
            $module = clientModule();
            answers(['POST /api/v1/zones' => refused($status, $error)]);
            $page = submit($module, 'do-zone-create', ['zone_name' => 'new.example']);
            has('The zone was not added.', $page);
            has('contact support', $page);
            foreach (['PanelDNS', 'panel.example', 'plan', 'Unauthenticated', 'SQLSTATE', 'token inv'] as $private) {
                hasNot($private, $page, "the page for \"{$error}\"");
            }
        }
    },

    'a page that cannot be loaded says so, instead of looking empty or naming anyone' => function () {
        $module = clientModule();
        TestApi::$dns = [];
        foreach ([[], ['pdns' => 'zones'], ['pdns' => 'records', 'zone_id' => 70], ['pdns' => 'zone-import'], ['pdns' => 'zone-export', 'zone_id' => 70]] as $query) {
            $page = page($module, $query);
            has('role="alert"', $page);
            hasNot('PanelDNS', $page);
            foreach (['no zones yet', 'no records', 'Add a zone first'] as $empty) {
                hasNot($empty, $page);
            }
        }
    },

    'an exported zone file does not name PanelDNS' => function () {
        $module = clientModule();
        answers(['GET /api/v1/zones/70/export' => [200, "; Zone: example.com\n; Generated by PanelDNS at 2026-12-25\n\$ORIGIN example.com.\nwww 3600 IN TXT \"PanelDNS; kept\"\n"]]);
        try {
            page($module, ['pdns' => 'zone-export', 'zone_id' => 70]);
            throw new Failed('no file');
        } catch (FileSent $file) {
            same('example.com.zone', $file->filename, 'name');
            same("; Zone: example.com\n\$ORIGIN example.com.\nwww 3600 IN TXT \"PanelDNS; kept\"\n", $file->body, 'body');
        }
    },

    'the sign-in link is made on the click and used as given' => function () {
        $module = clientModule();
        page($module);
        same([], TestApi::bodies('POST /api/v1/sub-clients/44/sso-token'), 'links made with the page');
        $url = 'https://dns.reseller.example/portal/sso/consume?token=ONCE&x=1';
        answers(['POST /api/v1/sub-clients/44/sso-token' => data(['login_url' => $url])]);
        try {
            $module->tabClientUsage(package(), service(20, ['sub_client_id' => '44']), [], ['pdns_action' => 'do-open-portal', 'csrf' => $_SESSION['paneldns_csrf_20']]);
            throw new Failed('no redirect');
        } catch (Redirected $redirect) {
            same($url, $redirect->getMessage(), 'address');
        }
        answers(['POST /api/v1/sub-clients/44/sso-token' => refused(500, 'Oops')]);
        has('The DNS control panel could not be opened', submit($module, 'do-open-portal', []));
    },

    'the button next to a zone opens that zone in the portal' => function () {
        $module = clientModule();
        $second = ['id' => 71, 'name' => 'second.example'] + ZONE;
        answers(['GET /api/v1/zones' => data([ZONE, $second], ['meta' => ['page' => 1, 'per_page' => 50, 'total' => 2]])]);
        preg_match_all('/<form\b[^>]*>.*?<\/form>/s', page($module, ['pdns' => 'zones']), $found);
        $forms = array_values(array_filter($found[0], static fn (string $form) => str_contains($form, 'do-open-portal') && str_contains($form, 'name="zone_id"')));
        same(2, count($forms), 'portal buttons');
        foreach (['70', '71'] as $i => $id) {
            has('name="zone_id" value="' . $id . '"', $forms[$i]);
            has('method="post"', $forms[$i]);
            has('name="_csrf_token"', $forms[$i]);
            has('name="csrf" value="' . $_SESSION['paneldns_csrf_20'] . '"', $forms[$i]);
            has('Open in DNS control panel', $forms[$i]);
        }

        $sso  = 'POST /api/v1/sub-clients/44/sso-token';
        $url  = 'https://dns.reseller.example/portal/sso/consume?token=ONCE';
        $post = static fn (array $fields) => $module->tabClientUsage(package(), service(20, ['sub_client_id' => '44']), [],
            $fields + ['pdns_action' => 'do-open-portal', 'csrf' => $_SESSION['paneldns_csrf_20']]);
        answers([$sso => data(['login_url' => $url])]);
        has('nothing was changed', $post(['zone_id' => '70', 'csrf' => 'wrong']));
        same([], TestApi::bodies($sso), 'links made without this page\'s token');
        foreach ([[['zone_id' => '70'], ['zone_id' => 70]], [[], []]] as [$fields, $body]) {
            TestApi::$sent = [];
            try {
                $post($fields);
                throw new Failed('no redirect');
            } catch (Redirected $redirect) {
                same($url, $redirect->getMessage(), 'address');
            }
            same([$body], TestApi::bodies($sso), 'sent');
        }
    },

    'no sign-in link is made for a zone that is not this account\'s' => function () {
        $sso = 'POST /api/v1/sub-clients/44/sso-token';
        foreach (['80', '81', '0', '', 'example.com', ['70']] as $id) {
            $module = clientModule();
            answers([
                'GET /api/v1/zones/80' => data(['id' => 80, 'name' => 'other.example', 'sub_client_id' => 45] + ZONE),
                $sso                   => data(['login_url' => 'https://dns.reseller.example/portal/sso/consume?token=ONCE']),
            ]);
            $page = submit($module, 'do-open-portal', ['zone_id' => $id]);
            has('That zone could not be found or loaded.', $page);
            hasNot('other.example', $page);
            same([], TestApi::bodies($sso), 'links for ' . json_encode($id));
        }

        // Gone between the check and the call: PanelDNS refuses it.
        $module = clientModule();
        answers([$sso => [422, ['ok' => false, 'error' => 'That zone is not one of this sub-client\'s zones.', 'reason' => 'zone_not_of_sub_client']]]);
        $page = submit($module, 'do-open-portal', ['zone_id' => '70']);
        has('That zone could not be found or loaded.', $page);
        hasNot('sub-client', $page);
    },

    'the nameservers shown are the zone\'s, then the package\'s, the server\'s and PanelDNS\'s' => function () {
        $query  = ['pdns' => 'records', 'zone_id' => 70];
        $module = clientModule();
        has('ns1.zone.example', page($module, $query, package(['ns1_hostname' => 'ns1.package.example'])));
        has('not known yet', page(clientModule([RECORD], ['nameservers' => []]), $query));

        // An older PanelDNS gives a zone no nameservers.
        $server = row(1, ['ns1_hostname' => 'ns1.server.example']);
        foreach ([
            ['ns1.package.example', package(['ns1_hostname' => 'ns1.package.example']), $server],
            ['ns1.server.example', package(), $server],
            ['ns1.org.example', package(), null],
        ] as [$expected, $package, $row]) {
            $module = clientModule([RECORD], [], $row);
            $zone   = ZONE;
            unset($zone['nameservers']);
            answers(['GET /api/v1/zones/70' => data($zone)]);
            has($expected, page($module, $query, $package));
        }
    },

    'a change that needs approval is not called done' => function () {
        foreach ([
            ['do-record-create', 'POST /api/v1/zones/70/records', []],
            ['do-record-update', 'PATCH /api/v1/zones/70/records/8', ['record_id' => '8']],
            ['do-record-delete', 'DELETE /api/v1/zones/70/records/8', ['record_id' => '8']],
        ] as [$action, $endpoint, $extra]) {
            $module = clientModule();
            answers([$endpoint => [202, ['ok' => true, 'data' => ['pending_change_id' => 3]]]]);
            $page = submit($module, $action, $extra + ['zone_id' => '70', 'type' => 'A', 'name' => 'www', 'content' => '192.0.2.2', 'ttl' => '3600']);
            has('sent for approval', $page);
            foreach (['Record added', 'Record saved', 'Record deleted'] as $done) {
                hasNot($done, $page);
            }
        }
    },

    'records the customer cannot change have no buttons, and a made-up request is refused' => function () {
        foreach ([
            ['type' => 'SOA'], ['type' => 'LOC'], ['is_protected' => true], ['read_only' => true, 'read_only_reason' => 'PanelDNS'],
        ] as $change) {
            $module = clientModule([$change + RECORD]);
            $page   = page($module, ['pdns' => 'records', 'zone_id' => 70, 'edit' => 8]);
            hasNot('do-record-delete', $page);
            hasNot('edit=8', $page);
            hasNot('Edit Record', $page);
            hasNot('PanelDNS', $page);
            foreach (['do-record-delete', 'do-record-update'] as $action) {
                submit($module, $action, ['zone_id' => '70', 'record_id' => '8', 'type' => 'A', 'name' => 'x', 'content' => '192.0.2.3']);
            }
            same([], TestApi::bodies('DELETE /api/v1/zones/70/records/8'), 'deletes');
            same([], TestApi::bodies('PATCH /api/v1/zones/70/records/8'), 'updates');
        }
    },

    'a priority can be removed, and the TTL range is PanelDNS\'s' => function () {
        $module = clientModule([['type' => 'MX', 'priority' => 10] + RECORD]);
        answers(['PATCH /api/v1/zones/70/records/8' => data(RECORD)]);
        $form = ['zone_id' => '70', 'record_id' => '8', 'type' => 'A', 'name' => 'www', 'content' => '192.0.2.2', 'priority' => ''];
        has('Record saved.', submit($module, 'do-record-update', $form + ['ttl' => '60']));
        same([['name' => 'www', 'type' => 'A', 'content' => '192.0.2.2', 'ttl' => 60, 'priority' => null]], TestApi::bodies('PATCH /api/v1/zones/70/records/8'), 'sent');
        foreach (['59', '86401', '1h'] as $ttl) {
            has('from 60 to 86400', submit($module, 'do-record-update', $form + ['ttl' => $ttl]));
        }
        same(1, count(TestApi::bodies('PATCH /api/v1/zones/70/records/8')), 'updates');
    },

    'a zone or record of another account cannot be opened or changed' => function () {
        $module = clientModule([RECORD], ['sub_client_id' => 99]);
        foreach (['do-zone-delete', 'do-zone-import', 'do-record-create', 'do-record-update', 'do-record-delete', 'do-dnssec-toggle'] as $action) {
            submit($module, $action, ['zone_id' => '70', 'record_id' => '8', 'type' => 'A', 'content' => '192.0.2.1', 'bind_text' => 'x']);
        }
        foreach (['records', 'zone-export'] as $view) {
            has('could not be found', page($module, ['pdns' => $view, 'zone_id' => 70]));
        }
        same([], array_values(array_filter(TestApi::$sent, static fn ($call) => $call['method'] !== 'GET')), 'changes sent');
    },

    'DNSSEC being turned off is not called off, and no DS records are offered then' => function () {
        $module = clientModule();
        answers([
            'POST /api/v1/zones/70/dnssec' => data(['enabled' => true, 'disable_pending' => true]),
            'GET /api/v1/zones/70/dnssec'  => data(['enabled' => true, 'disable_pending' => true, 'ds_records' => ['1 13 2 AB']]),
        ]);
        $page = submit($module, 'do-dnssec-toggle', ['zone_id' => '70', 'enable' => '0']);
        has('Turning off', $page);
        hasNot('DNSSEC is off.', $page);
        hasNot('1 13 2 AB', $page);
    },

    'turning DNSSEC off asks about the DS records first' => function () {
        $module = clientModule();
        answers(['GET /api/v1/zones/70/dnssec' => data(['enabled' => true, 'ds_records' => ['1 13 2 AB']])]);
        $page = page($module, ['pdns' => 'nameservers', 'zone_id' => 70]);
        has('1 13 2 AB', $page);
        has('Have you removed the DS records', $page);
    },

    'an over-long zone file is refused here, by characters' => function () {
        $module = clientModule();
        answers(['POST /api/v1/zones/70/import' => data([])]);
        has('up to 51,200 characters', submit($module, 'do-zone-import', ['zone_id' => '70', 'import_confirm' => '1', 'bind_text' => str_repeat('é', 51201)]));
        has('Zone file imported.', submit($module, 'do-zone-import', ['zone_id' => '70', 'import_confirm' => '1', 'bind_text' => str_repeat('é', 51200)]));
        same(1, count(TestApi::bodies('POST /api/v1/zones/70/import')), 'imports');
    },

    'values from PanelDNS cannot break out of the page' => function () {
        $evil   = '"><script>alert(1)</script>\'); evil(\'';
        $module = clientModule([['name' => $evil, 'content' => $evil] + RECORD], ['name' => $evil, 'nameservers' => [$evil]]);
        foreach ([['pdns' => 'zones'], ['pdns' => 'records', 'zone_id' => 70, 'edit' => 8], ['pdns' => 'zone-import'], []] as $query) {
            $page = page($module, $query);
            hasNot('<script', $page);
            hasNot("'); evil(", html_entity_decode($page, ENT_QUOTES) === $page ? '' : implode('', attributes($page, 'onsubmit')), 'a confirm() text');
        }
        $admin = bare($module->tabAdminActions(package(), service(20, ['sub_client_id' => '44', 'drift_not_found' => $evil]), [], []));
        hasNot('<script', $admin);
    },

    'a service without an account says so and calls nothing' => function () {
        $module = clientModule();
        has('not set up yet', page($module, [], null, service(20, ['sub_client_id' => ''])));
        same([], TestApi::$sent, 'requests');
    },

    'the service details show the customer an email and nothing internal' => function () {
        $module = clientModule();
        $info   = $module->getClientServiceInfo(service(20, ['sub_client_id' => '44', 'sub_client_email' => 'a@customer.example']), package());
        has('a@customer.example', $info);
        hasNot('PanelDNS', $info);
        hasNot('44', $info);
        has('44', $module->getAdminServiceInfo(service(20, ['sub_client_id' => '44']), package()));
    },
];

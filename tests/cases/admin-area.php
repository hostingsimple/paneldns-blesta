<?php

return [
    'the admin tab links to the reseller\'s own pages' => function () {
        $module = clientModule();
        answers(['GET /api/v1/token' => token()]);
        $page = $module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), [], []);
        has('href="https://panel.example/clients/44"', $page);
        has('href="https://panel.example/zones/70"', $page);
        hasNot('/admin/', str_replace('/admin/clients', '', $page));
        labelled($page);
    },

    'the admin tab says how many zones there are, not only the first page' => function () {
        $module = clientModule();
        answers(['GET /api/v1/zones' => data([ZONE], ['meta' => ['page' => 1, 'per_page' => 50, 'total' => 130]])]);
        has('Zones (first 1 of 130)', $module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), [], []));
    },

    'the admin tab reports a refused token, a missing sub-client and a deletion date' => function () {
        $module = clientModule();
        answers(['GET /api/v1/token' => refused(401, 'x'), 'GET /api/v1/sub-clients/44/summary' => refused(401, 'x')]);
        $page = $module->tabAdminActions(package(), service(20, [
            'sub_client_id' => '44', 'drift_not_found' => '2026-12-01', 'grace_period_deadline' => '2026-12-31',
        ]), [], []);
        foreach (['PanelDNS refused this server', 'HTTP 401', 'on 2026-12-01', 'with all its zones, on 2026-12-31'] as $text) {
            has($text, $page);
        }
    },

    'the admin tab says when the package has no welcome email' => function () {
        $service = service(20, ['sub_client_id' => '44']);
        $empty   = package([], ['email_content' => [(object) ['lang' => 'en_us', 'text' => '', 'html' => '<p></p>']]]);
        $full    = package([], ['email_content' => [(object) ['lang' => 'en_us', 'text' => 'Hello', 'html' => '']]]);
        has('no welcome email', clientModule()->tabAdminActions($empty, $service, [], []));
        hasNot('no welcome email', clientModule()->tabAdminActions($full, $service, [], []));
    },

    'an existing sub-client is linked by ID only, once, and only when confirmed' => function () {
        $form = ['pdns_admin_action' => 'link_existing', 'link_sub_client_id' => '44', 'link_confirm' => '1'];
        $link = static function (array $form, array $others = [], array $stored = ['sub_client_id' => '']): array {
            $module = clientModule();
            answers(['GET /api/v1/sub-clients/44' => data(['id' => 44, 'email' => 'theirs@customer.example'])]);
            Loader::$models['Services']->services = [20 => service(20, $stored)] + $others;
            $page = $module->tabAdminActions(package(), service(20, $stored), [], $form);
            return [$page, Loader::$models['Services']->services[20]];
        };

        [$page, $service] = $link($form);
        has('Sub-client linked', $page);
        same('44', field($service, 'sub_client_id'), 'linked');
        same('theirs@customer.example', field($service, 'sub_client_email'), 'email');

        foreach ([
            'Tick the confirmation'  => [['link_confirm' => ''] + $form],
            'Enter the numeric'      => [['link_sub_client_id' => 'theirs@customer.example'] + $form],
            'No sub-client with that ID' => [['link_sub_client_id' => '45'] + $form],
            'already linked to Blesta service 21' => [$form, [21 => service(21, ['sub_client_id' => '44'])]],
        ] as $text => $arguments) {
            [$page, $service] = $link(...$arguments);
            has($text, $page);
            same('', field($service, 'sub_client_id'), 'not linked');
            labelled($page);
        }

        [, $service] = $link($form, [], ['sub_client_id' => '43']);
        same('43', field($service, 'sub_client_id'), 'a linked service is not changed');
    },
];

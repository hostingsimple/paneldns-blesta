<?php

/** Open the staff tab of service 20. */
$tab = static fn (TestModule $module, array $get, array $post = []): string => $module->tabAdminActions(package(), service(20, ['sub_client_id' => '44']), $get, $post);

/** The page of server 1, with these services in Blesta. */
$server = static function (array $services, array $accounts = []): TestModule {
    $module = module();
    foreach ($services as $service) {
        $service->package = (object) ['id' => 3, 'module_id' => 9];
        $module->testRows[0]->module_id = 9;
        Loader::$models['Services']->services[$service->id] = $service;
    }
    Loader::$models['Packages']->packages[3] = package(['zone_limit' => '5', 'max_records' => '100']);
    $next = 100;
    answers([
        'GET /api/v1/token'          => token(),
        'GET /api/v1/licence-status' => SUBSCRIBED,
        'GET /api/v1/sub-clients'    => data($accounts, ['meta' => ['page' => 1, 'per_page' => 100, 'total' => count($accounts)]]),
        'POST /api/v1/sub-clients'   => static function () use (&$next) { return data(['id' => $next++]); },
        'GET /api/v1/org/nameservers' => data(['effective' => ['ns1.org.example']]),
    ]);
    return $module;
};
$open = static function (TestModule $module, array $post = []): string {
    $_GET = ['pdns_server' => '1'];
    return $module->manageModule((object) ['id' => 9, 'name' => 'PanelDNS', 'rows' => $module->testRows, 'groups' => []], $post);
};
$setup = ['pdns_manage_action' => 'setup', 'setup_confirm' => '1'];

return [
    // ── Comments on records ─────────────────────────────────────────────────

    'staff can read and change the comment on a record' => function () use ($tab) {
        $module = module();
        dnsAccount([['comment' => 'Old <b>note'] + RECORD]);
        answers(['PATCH /api/v1/zones/70/records/8' => data(RECORD)]);
        has('/tabAdminActions/?pdns_zone=70', $tab($module, []));
        $page = $tab($module, ['pdns_zone' => '70', 'edit' => '8']);
        has('Old &lt;b&gt;note', $page);
        labelled($page);

        $page = $tab($module, ['pdns_zone' => '70'], ['pdns_admin_action' => 'save_note', 'record_id' => '8', 'note' => ' New note ']);
        has('Comment saved.', $page);
        $tab($module, ['pdns_zone' => '70'], ['pdns_admin_action' => 'save_note', 'record_id' => '8', 'note' => '']);
        same([['comment' => 'New note'], ['comment' => null]], TestApi::bodies('PATCH /api/v1/zones/70/records/8'), 'only the comment is sent');
    },

    'a comment is refused when it is too long, elsewhere, or PanelDNS has none' => function () use ($tab) {
        $save = static fn (string $note) => ['pdns_admin_action' => 'save_note', 'record_id' => '8', 'note' => $note];

        $module = module();
        dnsAccount([['comment' => null] + RECORD]);
        $page = $tab($module, ['pdns_zone' => '70'], $save(str_repeat('é', 501)));
        has('up to 500 characters', $page);
        has('éééé</textarea>', $page, 'what was typed');

        $module = module();
        dnsAccount([['comment' => null] + RECORD], ['sub_client_id' => 45]);
        has('not one of this service', $tab($module, ['pdns_zone' => '70'], $save('x')));

        $module = module();
        dnsAccount([RECORD]);
        has('This PanelDNS has no comments', $tab($module, ['pdns_zone' => '70'], $save('x')));
        ok(!in_array('PATCH', array_column(TestApi::$sent, 'method'), true), 'nothing was sent');
    },

    // ── One server's page ───────────────────────────────────────────────────

    'a server\'s page checks it and lists its sub-clients with their services' => function () use ($server, $open) {
        $module = $server([service(20, ['sub_client_id' => '44']), service(21, ['sub_client_id' => ''])], [
            ['id' => 44, 'name' => 'Ada <i>', 'email' => 'a@customer.example', 'status' => 'active', 'zone_limit' => 5],
            ['id' => 45, 'name' => 'Bob', 'email' => 'b@customer.example', 'status' => 'suspended', 'zone_limit' => 0],
        ]);
        $page = $open($module);
        has('has everything the module needs', $page);
        has('Ada &lt;i&gt;', $page);
        has('b@customer.example', $page);
        has('/admin/clients/servicetab/5/20/tabAdminActions/', $page);
        has('Services without a sub-client (1)', $page);
        has('/admin/settings/company/modules/manage/9/?pdns_server=1', $page);
        labelled($page);
        ok(!in_array('POST', array_column(TestApi::$sent, 'method'), true), 'opening it changes nothing');

        answers(['GET /api/v1/token' => refused(401, 'Unauthenticated.'), 'GET /api/v1/sub-clients' => refused(401, 'Unauthenticated.')]);
        has('PanelDNS refused this server', $open($module));
    },

    'services without a sub-client are set up together' => function () use ($server, $open, $setup) {
        $module = $server([
            service(20, ['sub_client_id' => '44']),
            service(21, ['sub_client_id' => '', 'sub_client_email' => 'x@customer.example']),
            service(22, ['sub_client_id' => '', 'sub_client_email' => 'y@customer.example'], 'suspended'),
            service(23, ['sub_client_id' => ''], 'pending'), service(24, ['sub_client_id' => ''], 'canceled'),
            service(25, ['sub_client_id' => '', 'sub_client_email' => 'z@customer.example'], 'active', ['module_row_id' => 2]),
        ]);
        answers(['PATCH /api/v1/sub-clients/101' => data(['id' => 101])]);

        has('Tick the confirmation box', $open($module, ['pdns_manage_action' => 'setup']));
        same([], TestApi::bodies('POST /api/v1/sub-clients'), 'without the confirmation');

        $page = $open($module, $setup);
        same(['x@customer.example', 'y@customer.example'], array_column(TestApi::bodies('POST /api/v1/sub-clients'), 'email'), 'created');
        same([['status' => 'suspended']], TestApi::bodies('PATCH /api/v1/sub-clients/101'), 'a suspended service gets a suspended sub-client');
        $services = Loader::$models['Services']->services;
        same(['44', '100', '101', '', '', ''], array_map(static fn ($s) => field($s, 'sub_client_id'), array_values($services)), 'stored');
        same('ns1.org.example', field($services[21], 'nameservers'), 'nameservers');
        has('Services without a sub-client (0)', $page);
        has('Sub-client 100 was created.', $page);
        hasNot('email', implode(' ', array_column(TestApi::$sent, 'path')), 'no look-up by email');
    },

    'an address PanelDNS already has is left for staff, and never linked' => function () use ($server, $open, $setup) {
        $module = $server([service(21, ['sub_client_id' => '', 'sub_client_email' => "o'x@customer.example"]), service(22, ['sub_client_id' => '', 'sub_client_email' => 'y@customer.example'])],
            [['id' => 45, 'name' => 'Bob', 'email' => "o'x@customer.example", 'status' => 'active', 'zone_limit' => 0]]);
        answers(['POST /api/v1/sub-clients' => static fn (array $call) => $call['body']['email'] === 'y@customer.example'
            ? data(['id' => 50]) : refused(422, 'The email has already been taken.', ['errors' => ['email' => ['The email has already been taken.']]])]);
        $page = $open($module, $setup);
        has('Needs review', $page);
        has('o&#039;x@customer.example', $page);
        hasNot('&amp;#039;', $page);
        same('', field(Loader::$models['Services']->services[21], 'sub_client_id'), 'not linked');
        same('50', field(Loader::$models['Services']->services[22], 'sub_client_id'), 'the next one goes on');
    },

    'setting up stops at what would stop every service' => function () use ($server, $open, $setup) {
        $two = [service(21, ['sub_client_id' => '', 'sub_client_email' => 'x@customer.example']), service(22, ['sub_client_id' => '', 'sub_client_email' => 'y@customer.example'])];
        foreach ([refused(429, 'Too many'), refused(401, 'Unauthenticated.'), [0, '']] as $answer) {
            $module = $server(unserialize(serialize($two)));
            answers(['POST /api/v1/sub-clients' => $answer]);
            has('The rest were not tried', $open($module, $setup));
            same(1, count(TestApi::bodies('POST /api/v1/sub-clients')), 'tried');
        }
        $module = $server(unserialize(serialize($two)));
        answers(['GET /api/v1/licence-status' => [200, ['ok' => true, 'data' => ['sub_status' => 'cancelled', 'modules_unlocked' => []]]]]);
        has('subscription cancelled', $open($module, $setup));
        same([], TestApi::bodies('POST /api/v1/sub-clients'), 'tried');

        $many = [];
        for ($i = 0; $i < 52; $i++) {
            $many[] = service(100 + $i, ['sub_client_id' => '', 'sub_client_email' => "c{$i}@customer.example"]);
        }
        $module = $server($many);
        has('50 services were handled', $open($module, $setup));
        same(50, count(TestApi::bodies('POST /api/v1/sub-clients')), 'one run');
    },
];

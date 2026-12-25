<?php

$fields = ['name' => 'Main', 'base_url' => 'https://panel.example/', 'api_token' => 'NEWTOKEN', 'ns1_hostname' => '', 'soa_email' => ''];

$save = static function (TestModule $module, array $changes = [], ?object $current = null) use ($fields): array {
    $vars = $changes + $fields;
    return $current ? $module->editModuleRow($current, $vars) : $module->addModuleRow($vars);
};

return [
    'a server is saved, with only its token encrypted' => function () use ($save) {
        $module = module();
        answers(['GET /api/v1/token' => token()]);
        $meta = $save($module, ['ns1_hostname' => ' ns1.host.example ']);
        same(false, $module->errors(), 'errors');
        same('https://panel.example', value($meta, 'base_url'), 'address');
        same('ns1.host.example', value($meta, 'ns1_hostname'), 'nameserver');
        same(['api_token'], array_column(array_filter($meta, static fn ($m) => $m['encrypted']), 'key'), 'encrypted fields');
    },

    'a token without the scopes the module needs is refused by name' => function () use ($save) {
        $module = module();
        answers([
            'GET /api/v1/token'          => token(['scopes' => ['zones:read', 'records:read', 'sub_clients:read']]),
            'GET /api/v1/licence-status' => SUBSCRIBED,
        ]);
        same([], $save($module), 'nothing saved');
        has('sub_clients:write, zones:write, records:write', json_encode($module->errors(), JSON_UNESCAPED_SLASHES));
    },

    'a refused, restricted or unreachable token each says so' => function () use ($save) {
        foreach ([
            ['PanelDNS refused this API token', refused(401, 'Unauthenticated.')],
            ['limited to some zones', token(['restricted' => true])],
            ['no usable answer', [0, '']],
            ['no usable answer', [200, '<html>Another site</html>']],
        ] as [$text, $answer]) {
            $module = module();
            answers(['GET /api/v1/token' => $answer]);
            same([], $save($module), 'nothing saved');
            has($text, json_encode($module->errors()));
        }
    },

    'an older PanelDNS without the token endpoint still works' => function () use ($save) {
        $module = module();
        answers(['GET /api/v1/licence-status' => SUBSCRIBED]);
        ok($save($module) !== [], 'saved');
        answers(['GET /api/v1/licence-status' => refused(401, 'Unauthenticated.')]);
        same([], $save($module), 'a refused token is not');
        $vars = [];
        $page = $module->manageModule((object) ['id' => 9, 'name' => 'PanelDNS', 'rows' => $module->testRows, 'groups' => []], $vars);
        hasNot('alert', bare($page), 'the server list');
    },

    'the server list warns about an expiring token and a missing default DNS server' => function () {
        $module = module();
        answers(['GET /api/v1/token' => token(['days_left' => 9, 'default_dns_server' => null])]);
        $vars = [];
        $page = $module->manageModule((object) ['id' => 9, 'name' => 'PanelDNS', 'rows' => $module->testRows, 'groups' => [
            (object) ['id' => 4, 'name' => 'Pool <1>', 'rows' => [1]],
        ]], $vars);
        has('expires in 9 days', $page);
        has('no default DNS server', $page);
        has('Pool &lt;1&gt;', $page);
        has('settings/company/modules/editrow/9/1/', $page);
        has('settings/company/modules/addgroup/9', $page);
        same(1, count(TestApi::$sent), 'requests');
        $module->manageModule((object) ['id' => 9, 'rows' => $module->testRows], $vars);
        same(1, count(TestApi::$sent), 'requests after a second look');
    },

    'a blank token keeps the stored one' => function () use ($save) {
        $module = module();
        answers(['GET /api/v1/token' => token()]);
        $meta = $save($module, ['api_token' => ''], row());
        same('7|SECRETTOKENVALUE', value($meta, 'api_token'), 'token');
    },

    'the stored token is not sent to a changed address' => function () use ($save) {
        $module = module();
        TestApi::$dns['other.example'] = ['93.184.215.15'];
        same([], $save($module, ['api_token' => '', 'base_url' => 'https://other.example'], row()), 'nothing saved');
        same([], TestApi::$sent, 'requests');
        has('Base URL has changed', json_encode($module->errors()));
    },

    'the edit form never holds the stored token, and lists the scopes' => function () {
        $module = module();
        $vars   = [];
        $page   = $module->manageEditRow(row(), $vars);
        hasNot('SECRETTOKENVALUE', $page, 'the form');
        has('value="https://panel.example"', $page);
        has('sub_clients:write', $page);
        has('Leave blank to keep', $page);
        hasNot('Leave blank to keep the current', $module->manageAddRow($vars), 'the add form');
    },

    'bad server fields are refused' => function () use ($save) {
        foreach ([['base_url' => 'http://panel.example'], ['name' => ''], ['ns1_hostname' => 'not a host'], ['soa_email' => 'nobody']] as $bad) {
            $module = module();
            answers(['GET /api/v1/token' => token()]);
            same([], $save($module, $bad), key($bad));
            same([], TestApi::$sent, 'requests');
        }
    },
];

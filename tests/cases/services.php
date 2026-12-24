<?php

$create = ['use_module' => 'true', 'client_id' => 5];

return [
    'a new service creates a sub-client and stores its details' => function () use ($create) {
        $module = module();
        answers([
            'GET /api/v1/licence-status'  => SUBSCRIBED,
            'GET /api/v1/legal-version'   => [200, ['ok' => true, 'version' => '2026-11-04', 'data' => ['version' => '2026-11-04']]],
            'POST /api/v1/sub-clients'    => [201, ['ok' => true, 'data' => ['id' => 44]]],
            'GET /api/v1/org/nameservers' => data(['effective' => ['ns1.org.example', 'ns2.org.example']]),
        ]);
        $fields = $module->addService(package(['zone_limit' => '5', 'max_records' => '100']), $create);
        same(false, $module->errors(), 'errors');
        same('44', value($fields, 'sub_client_id'), 'sub-client');
        same('client@customer.example', value($fields, 'sub_client_email'), 'email');
        same('ns1.org.example, ns2.org.example', value($fields, 'nameservers'), 'nameservers for the welcome email');
        same([['name' => 'Ada Lovelace', 'email' => 'client@customer.example', 'zone_limit' => 5, 'max_records' => 100,
            'terms_acknowledged' => true, 'terms_version' => '2026-11-04']], TestApi::bodies('POST /api/v1/sub-clients'), 'sent');
    },

    'no email is asked of PanelDNS' => function () use ($create) {
        $module = module();
        answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => data(['id' => 44])]);
        $module->addService(package(['send_welcome_email' => 'true']), $create);
        foreach (TestApi::$sent as $call) {
            ok(!str_contains($call['path'], 'invit') && !str_contains($call['path'], 'sso'), $call['path']);
        }
    },

    'the default welcome email uses tags the module provides, and does not name PanelDNS' => function () {
        $module    = module();
        $templates = Configure::get('Paneldns.email_templates');
        same(['en_us', 'es_es', 'fr_fr', 'de_de', 'pt_pt', 'pt_br'], array_keys($templates), 'languages');
        $tags     = json_decode((string) file_get_contents(PANELDNS_MODULE_DIR . '/config.json'), true)['email_tags'];
        foreach (array_merge(array_column($templates, 'text'), array_column($templates, 'html')) as $body) {
            hasNot('paneldns', $body, 'the template');
            preg_match_all('/\{(\w+)\.(\w+)\}/', $body, $found, PREG_SET_ORDER);
            same(['nameservers', 'sub_client_email'], array_column($found, 2), 'the tags of the template');
            foreach ($found as [$tag, $group, $key]) {
                ok(in_array($key, $tags[$group] ?? [], true), "{$tag} is declared");
            }
        }
    },

    'a second service gets its own address, from the admin or the customer' => function () use ($create) {
        $module = module();
        foreach (['getAdminAddFields', 'getClientAddFields'] as $method) {
            same('sub_client_email', $module->$method(package())->getFields()[0]->fields[0]->params['name'], $method);
        }
        answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => data(['id' => 45])]);
        $fields = $module->addService(package(), $create + ['sub_client_email' => 'second@customer.example']);
        same('second@customer.example', TestApi::bodies('POST /api/v1/sub-clients')[0]['email'], 'sent');
        same('second@customer.example', value($fields, 'sub_client_email'), 'stored');
        ok(!$module->validateService(package(), ['sub_client_email' => 'nonsense']), 'a bad address is refused');
        ok($module->validateService(package(), ['sub_client_email' => '']), 'a blank one is not');
    },

    'an address in use is never linked, and the message says what to do' => function () use ($create) {
        foreach ([
            refused(422, 'The email has already been taken.', ['errors' => ['email' => ['The email has already been taken.']]]),
            refused(409, 'In use.', ['reason' => 'owner_email_exists']),
        ] as $answer) {
            $module = module();
            answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => $answer]);
            same(null, $module->addService(package(), $create), 'no service fields');
            has('enter a different DNS account email', json_encode($module->errors()));
            same(1, count(TestApi::bodies('POST /api/v1/sub-clients')), 'creates');
            same([], TestApi::bodies('GET /api/v1/sub-clients'), 'searches');
        }
    },

    'a sub-client ID from the order form is not used' => function () {
        $module = module();
        $fields = $module->addService(package(), ['use_module' => 'false', 'sub_client_id' => '1', 'sub_client_email' => 'x@customer.example']);
        same('', value($fields, 'sub_client_id'), 'sub-client');
        same([], TestApi::$sent, 'requests');
    },

    'a cancellation is refused when the sub-client could not be suspended' => function () {
        $module = module();
        Loader::$models['Services']->services = [20 => service(20, ['sub_client_id' => '44'])];
        answers(['PATCH /api/v1/sub-clients/44' => refused(500, 'Server error')]);
        same(null, $module->cancelService(package(['grace_period' => '14']), service(20, ['sub_client_id' => '44'])), 'fields');
        has('not cancelled', json_encode($module->errors()));
    },

    'a grace period suspends now and stores the deletion date' => function () {
        $module = module();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44])]);
        $fields = $module->cancelService(package(['grace_period' => '14']), service(20, ['sub_client_id' => '44', 'other' => 'kept']));
        same([['status' => 'suspended']], TestApi::bodies('PATCH /api/v1/sub-clients/44'), 'sent');
        same(date('Y-m-d', strtotime('+14 days')), value($fields, 'grace_period_deadline'), 'deletion date');
        same('44', value($fields, 'sub_client_id'), 'the other fields are kept');
        same('kept', value($fields, 'other'), 'the other fields are kept');
        same([], TestApi::bodies('DELETE /api/v1/sub-clients/44'), 'deletes');
    },

    'a sub-client another live service uses is not deleted or suspended' => function () {
        foreach (['0', '14'] as $grace) {
            $module = module();
            Loader::$models['Services']->services = [20 => service(20, ['sub_client_id' => '44']), 21 => service(21, ['sub_client_id' => '44'])];
            $module->cancelService(package(['grace_period' => $grace]), service(20, ['sub_client_id' => '44']));
            same([], TestApi::$sent, "requests with a grace period of {$grace}");
        }
        // The same PanelDNS entered twice as a server; and one on another PanelDNS.
        foreach (['https://panel.example/' => 0, 'https://other.example' => 1] as $url => $deletes) {
            $module = module();
            $module->testRows[] = row(2, ['base_url' => $url]);
            Loader::$models['Services']->services = [21 => service(21, ['sub_client_id' => '44'], 'active', ['module_row_id' => 2])];
            $module->cancelService(package(), service(20, ['sub_client_id' => '44']));
            same($deletes, count(TestApi::bodies('DELETE /api/v1/sub-clients/44')), "deletes with a service on {$url}");
        }
    },

    'nothing is deleted when the other services cannot be read' => function () {
        $module = module();
        Loader::$models['Services']->searchFails = true;
        $module->cancelService(package(), service(20, ['sub_client_id' => '44']));
        same([], TestApi::$sent, 'requests');
        has('nothing was deleted', json_encode($module->errors()));
    },

    'restoring a cancelled service clears its deletion date' => function () {
        $module = module();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44])]);
        $fields = $module->uncancelService(package(), service(20, ['sub_client_id' => '44', 'grace_period_deadline' => '2026-12-31'], 'canceled'));
        same([['status' => 'active']], TestApi::bodies('PATCH /api/v1/sub-clients/44'), 'sent');
        same('', value($fields, 'grace_period_deadline'), 'deletion date');
        same('44', value($fields, 'sub_client_id'), 'sub-client');
    },

    'restoring a service whose sub-client is gone makes a new one and says so' => function () {
        $module = module();
        answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => data(['id' => 46])]);
        $fields = $module->uncancelService(package(), service(20, ['sub_client_id' => '44', 'sub_client_email' => 'a@customer.example'], 'canceled'));
        same('46', value($fields, 'sub_client_id'), 'sub-client');
        has('already been deleted', json_encode($module->getMessages()));
    },

    'a failed suspension tells staff why, without markup' => function () {
        $module = module();
        answers(['PATCH /api/v1/sub-clients/44' => refused(403, 'Scope <b>missing</b>')]);
        $module->suspendService(package(), service(20, ['sub_client_id' => '44']));
        $error = json_encode($module->errors());
        has('HTTP 403', $error);
        hasNot('<b>', $error);
    },
];

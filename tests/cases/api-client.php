<?php

/** A call from the module through the real client, as paneldns.php makes one. */
$call = static function (TestModule $module, string $method, ...$args) {
    return (fn () => $this->makeApiFromRow($this->getModuleRow())->$method(...$args))->bindTo($module, Paneldns::class)();
};

return [
    'an API call reaches the module log and does not stop the page' => function () {
        // The real client and an address nothing listens on: this needs no stand-in, so it
        // also runs on older versions, where it fails.
        $module = module(row(1, ['base_url' => 'https://127.0.0.1:9']));
        Paneldns::$apiFactory = null;
        $module->suspendService(package(), service(20, ['sub_client_id' => '44']));
        ok($module->testLog !== [], 'the call was logged');
        ok($module->errors() !== false, 'and the failure reported');
    },

    'a successful call is logged in both directions' => function () use ($call) {
        $module = module();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44, 'status' => 'suspended'])]);
        $call($module, 'patchSubClient', 44, ['status' => 'suspended']);
        same(['input', 'output'], array_column($module->testLog, 'direction'), 'directions');
        has('panel.example|PATCH /api/v1/sub-clients/44', $module->logText());
        has('"status":200', $module->logText());
    },

    'the log holds no token, sign-in link, email or zone file' => function () use ($call) {
        $module = module();
        answers([
            'POST /api/v1/sub-clients/44/sso-token' => data(['login_url' => 'https://panel.example/portal/sso/consume?token=ONETIME']),
            'GET /api/v1/sub-clients/44'            => data(['id' => 44, 'email' => 'a@customer.example']),
            'POST /api/v1/zones/70/import'          => refused(422, 'Line 2 of 7|SECRETTOKENVALUE is wrong'),
        ]);
        $call($module, 'mintSsoToken', 44);
        $call($module, 'getSubClient', 44);
        $call($module, 'post', '/api/v1/zones/70/import', ['zone_file' => 'www IN A 192.0.2.9']);
        $log = $module->logText();
        foreach (['SECRETTOKENVALUE', 'ONETIME', 'a@customer.example', '192.0.2.9'] as $secret) {
            hasNot($secret, $log, 'the log');
        }
        has('Line 2 of [REDACTED] is wrong', $log);
        has('[18 bytes]', $log);
    },

    'nothing is sent to an address that is not https and public' => function () use ($call) {
        foreach ([
            'http://panel.example'        => 'not_https',
            'https://user@panel.example'  => 'not_https',
            'https://inside.example'      => 'address_not_public',
            'https://mixed.example'       => 'address_not_public',
            'https://169.254.169.254'     => 'address_not_public',
            'https://198.18.0.5'          => 'address_not_public',
            'https://nowhere.example'     => 'host_not_found',
            'https://[::1]'               => 'host_not_found',
        ] as $url => $reason) {
            $module = module(row(1, ['base_url' => $url]));
            TestApi::$dns += ['inside.example' => ['10.0.0.8'], 'mixed.example' => ['93.184.215.14', '127.0.0.1']];
            same($reason, $call($module, 'getToken')['reason'], $url);
            same([], TestApi::$sent, "requests sent to {$url}");
        }
    },

    'the request is pinned to the checked address and always verifies the certificate' => function () use ($call) {
        $module = module(row(1, ['base_url' => 'https://panel.example:8443']));
        Configure::set('Blesta.curl_verify_ssl', false);
        $call($module, 'getToken');
        Configure::set('Blesta.curl_verify_ssl', null);
        $opts = TestApi::$sent[0]['opts'];
        same(['panel.example:8443:93.184.215.14'], $opts[CURLOPT_RESOLVE], 'pin');
        same(1, $opts[CURLOPT_SSL_VERIFYPEER], 'peer check');
        same(2, $opts[CURLOPT_SSL_VERIFYHOST], 'host check');
        same(CURLPROTO_HTTPS, $opts[CURLOPT_PROTOCOLS], 'protocols');
        same(false, $opts[CURLOPT_FOLLOWLOCATION], 'redirects');
    },
];

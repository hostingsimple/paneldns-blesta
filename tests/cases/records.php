<?php

/** The inputs of the record form: name => value. */
$inputs = static function (string $page): array {
    $form = substr($page, strpos($page, 'id="pdns-record"'));
    $form = substr($form, 0, strpos($form, '</form>'));
    preg_match_all('/<input[^>]*\sname="([^"]+)"[^>]*\svalue="([^"]*)"/', $form, $found, PREG_SET_ORDER);
    $inputs = [];
    foreach ($found as [, $name, $value]) {
        $inputs[$name] = html_entity_decode($value, ENT_QUOTES);
    }
    preg_match_all('/<select[^>]*\sname="([^"]+)"[^>]*>(.*?)<\/select>/s', $form, $found, PREG_SET_ORDER);
    foreach ($found as [, $name, $options]) {
        $inputs[$name] = preg_match('/value="([^"]*)" selected/', $options, $m) === 1 ? $m[1] : preg_replace('/^.*?value="([^"]*)".*$/s', '$1', $options);
    }
    return array_diff_key($inputs, ['_csrf_token' => '', 'csrf' => '']);
};

/** One value of each type that has a form of several parts, as PanelDNS stores it. */
$parted = [
    'SRV'   => ['10 5060 sip.example.net', 5],
    'CAA'   => ['0 issue "letsencrypt.org"', null],
    'TLSA'  => ['3 1 1 0b9fa5a59eed715c26c1020c711b4f6ec42d58b0015e14337a39dad301c5afc3', null],
    'SSHFP' => ['4 2 0b9fa5a59eed715c26c1020c711b4f6ec42d58b0015e14337a39dad301c5afc3', null],
    'HTTPS' => ['1 . alpn="h2,h3" port=8443', null],
    'NAPTR' => ['100 10 "u" "E2U+sip" "!^.*$!sip:info@example.com!" .', null],
];

$created = [201, ['ok' => true, 'data' => RECORD]];

return [
    'each record type has a form of its own, reached by a link' => function () use ($inputs) {
        $module = clientModule();
        foreach ([
            'A' => ['content'], 'MX' => ['priority', 'content'], 'SRV' => ['priority', 'weight', 'port', 'target'],
            'CAA' => ['flags', 'tag', 'value'], 'TLSA' => ['usage', 'selector', 'matching', 'data'], 'ALIAS' => ['content'],
        ] as $type => $fields) {
            $page = page($module, ['pdns' => 'records', 'zone_id' => 70, 'type' => $type]);
            $have = array_keys($inputs($page));
            sort($have);
            $want = array_merge($fields, ['name', 'ttl', 'type', 'zone_id', 'pdns_action']);
            sort($want);
            same($want, $have, "the {$type} form");
            same($type, $inputs($page)['type'], 'type sent');
            has('&amp;type=' . $type . '#pdns-record', $page);
            labelled($page);
        }
        same('A', $inputs(page($module, ['pdns' => 'records', 'zone_id' => 70, 'type' => '"><b>']))['type'], 'an unknown type');
    },

    'a record of several parts is put together' => function () use ($created) {
        foreach ([
            ['SRV', ['priority' => '5', 'weight' => '10', 'port' => '5060', 'target' => 'sip.example.net'], '10 5060 sip.example.net', 5],
            ['CAA', ['flags' => '0', 'tag' => 'issue', 'value' => 'letsencrypt.org'], '0 issue "letsencrypt.org"', null],
            ['HTTPS', ['order' => '1', 'target' => '.', 'params' => ''], '1 .', null],
            ['NAPTR', ['order' => '1', 'preference' => '2', 'letters' => 'u', 'service' => 'E2U+sip', 'regexp' => '', 'target' => '.'], '1 2 "u" "E2U+sip" "" .', null],
        ] as [$type, $fields, $content, $priority]) {
            $module = clientModule();
            answers(['POST /api/v1/zones/70/records' => $created]);
            has('Record added.', submit($module, 'do-record-create', ['zone_id' => '70', 'type' => $type, 'name' => 'x', 'ttl' => '300'] + $fields));
            same([['name' => 'x', 'type' => $type, 'content' => $content, 'ttl' => 300, 'priority' => $priority]], TestApi::bodies('POST /api/v1/zones/70/records'), $type);
        }
    },

    'a stored record comes back unchanged from its form' => function () use ($inputs, $parted) {
        foreach ($parted as $type => [$content, $priority]) {
            $module = clientModule([['type' => $type, 'content' => $content, 'priority' => $priority] + RECORD]);
            $form   = $inputs(page($module, ['pdns' => 'records', 'zone_id' => 70, 'edit' => 8]));
            ok(!isset($form['content']), "{$type} is shown in parts");
            answers(['PATCH /api/v1/zones/70/records/8' => data(RECORD)]);
            submit($module, $form['pdns_action'], $form);
            same([['name' => 'www', 'type' => $type, 'content' => $content, 'ttl' => 3600, 'priority' => $priority]], TestApi::bodies('PATCH /api/v1/zones/70/records/8'), $type);
        }
        // Values the parts cannot hold are edited whole.
        foreach (['CAA' => '0 contactemail "admin@example.com"', 'TLSA' => 'odd "value"'] as $type => $content) {
            $form = $inputs(page(clientModule([['type' => $type, 'content' => $content] + RECORD]), ['pdns' => 'records', 'zone_id' => 70, 'edit' => 8]));
            same($content, $form['content'], $type);
        }
    },

    'a record that cannot be right is refused before PanelDNS is asked' => function () {
        foreach ([
            'IPv4 address'     => ['A', ['content' => '2001:db8::1']],
            'IPv6 address'     => ['AAAA', ['content' => '192.0.2.1']],
            'a host name'      => ['CNAME', ['content' => '192.0.2.1']],
            'An MX record needs one' => ['MX', ['content' => 'mail.example.com', 'priority' => '']],
            'Please check each field' => ['SRV', ['priority' => '1', 'weight' => '1', 'port' => '', 'target' => 'a.example']],
            'check each field' => ['CAA', ['flags' => '0', 'tag' => 'issue', 'value' => 'x" "y']],
        ] as $text => [$type, $fields]) {
            $module = clientModule();
            $page   = submit($module, 'do-record-create', ['zone_id' => '70', 'type' => $type, 'name' => 'typed'] + $fields);
            has($text, $page, $type);
            has('value="typed"', $page);
            has('name="type" value="' . $type . '"', $page);
            same([], TestApi::bodies('POST /api/v1/zones/70/records'), 'sent');
        }
    },

    '@ as the value of a host record means the zone' => function () use ($created) {
        $module = clientModule();
        answers(['POST /api/v1/zones/70/records' => $created]);
        submit($module, 'do-record-create', ['zone_id' => '70', 'type' => 'CNAME', 'name' => 'www', 'content' => '@']);
        same('example.com', TestApi::bodies('POST /api/v1/zones/70/records')[0]['content'], 'sent');
    },

    'a refused ALIAS record says what the rules are, in the module\'s words' => function () {
        foreach ([403, 422] as $status) {
            $module = clientModule();
            answers(['POST /api/v1/zones/70/records' => refused($status, 'PowerDNS on this server has no resolver set, so ALIAS is off.')]);
            $page = submit($module, 'do-record-create', ['zone_id' => '70', 'type' => 'ALIAS', 'name' => '@', 'content' => 'app.host.example']);
            has('A name can have one ALIAS record', $page);
            hasNot('resolver', $page);
            hasNot('PowerDNS', $page);
        }
    },

    'records can be searched by text and type without JavaScript' => function () {
        $module = clientModule([
            RECORD, ['id' => 9, 'name' => 'mail', 'type' => 'MX', 'content' => 'mx1.Example.net', 'priority' => 10] + RECORD,
            ['id' => 10, 'name' => 'txt', 'type' => 'TXT', 'content' => 'mx1 is not here'] + RECORD,
        ]);
        $names = static function (array $query) use ($module): array {
            preg_match_all('/dnsm-c2"><span class="dnsm-host">([^<]*)</', page($module, ['pdns' => 'records', 'zone_id' => 70] + $query), $found);
            return $found[1];
        };
        same(['www', 'mail', 'txt'], $names([]), 'all');
        same(['mail', 'txt'], $names(['q' => 'MX1']), 'by value');
        same(['www'], $names(['q' => 'ww']), 'by name');
        same(['mail'], $names(['q' => 'mx1', 'show' => 'mx']), 'by value and type');
        same([], $names(['q' => 'nothing']), 'no match');

        $page = page($module, ['pdns' => 'records', 'zone_id' => 70, 'q' => '"><script>x</script>', 'show' => ['a']]);
        hasNot('<script>x', $page);
        has('No records match.', $page);
        has('<form method="get" action="/client/services/manage/20/tabClientUsage/"', $page);
        hasNot('csrf', substr($page, strpos($page, 'role="search"'), 900));
    },

    'comments on records are never shown to the customer' => function () {
        $module = clientModule([['comment' => 'Private note about Ada'] + RECORD]);
        foreach ([[], ['edit' => 8], ['q' => 'Private']] as $query) {
            hasNot('Private note', page($module, ['pdns' => 'records', 'zone_id' => 70] + $query));
        }
        has('No records match.', page($module, ['pdns' => 'records', 'zone_id' => 70, 'q' => 'Private note']));
    },

    // ── Default records of a package ────────────────────────────────────────

    'a new zone gets the package\'s default records' => function () use ($created) {
        $module = clientModule();
        answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => ZONE]], 'POST /api/v1/zones/70/records' => $created]);
        $lines = "@ A 192.0.2.10\r\n\r\nwww  cname  @\n@ MX 10 mail.{domain}\n@ TXT v=spf1 mx  -all\n_sip._tcp SRV 5 10 5060 sip.example.net";
        has('Zone example.com added.', submit($module, 'do-zone-create', ['zone_name' => 'example.com'], package(['default_records' => $lines])));
        same([
            ['name' => '@', 'type' => 'A', 'content' => '192.0.2.10', 'ttl' => 3600, 'priority' => null],
            ['name' => 'www', 'type' => 'CNAME', 'content' => 'example.com', 'ttl' => 3600, 'priority' => null],
            ['name' => '@', 'type' => 'MX', 'content' => 'mail.example.com', 'ttl' => 3600, 'priority' => 10],
            ['name' => '@', 'type' => 'TXT', 'content' => 'v=spf1 mx  -all', 'ttl' => 3600, 'priority' => null],
            ['name' => '_sip._tcp', 'type' => 'SRV', 'content' => '10 5060 sip.example.net', 'ttl' => 3600, 'priority' => 5],
        ], TestApi::bodies('POST /api/v1/zones/70/records'), 'sent');
    },

    'a default record that fails leaves the zone in place and is logged' => function () use ($created) {
        $module = clientModule();
        $answer = [refused(422, 'Refused by provider'), refused(422, 'It exists', ['reason' => 'duplicate_record']), $created];
        answers([
            'POST /api/v1/zones'            => [201, ['ok' => true, 'data' => ZONE]],
            'POST /api/v1/zones/70/records' => static function () use (&$answer) { return array_shift($answer); },
        ]);
        $page = submit($module, 'do-zone-create', ['zone_name' => 'example.com'], package(['default_records' => "a A 192.0.2.1\nb A 192.0.2.2\nc A 192.0.2.3"]));
        has('Zone example.com added, but some of its standard records are missing.', $page);
        hasNot('provider', $page);
        same(3, count(TestApi::bodies('POST /api/v1/zones/70/records')), 'all were tried');
        ok(!in_array('DELETE', array_column(TestApi::$sent, 'method'), true), 'the zone stays');
        has('a A: HTTP 422 Refused by provider', $module->logText(), 'the log');
        hasNot('b A', $module->logText(), 'the log');

        // Too many requests, or no answer: the rest would fail as well.
        foreach ([refused(429, 'Slow down'), [0, '']] as $stop) {
            $module = clientModule();
            answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => ZONE]], 'POST /api/v1/zones/70/records' => $stop]);
            has('standard records are missing', submit($module, 'do-zone-create', ['zone_name' => 'example.com'], package(['default_records' => "a A 192.0.2.1\nb A 192.0.2.2"])));
            same(1, count(TestApi::bodies('POST /api/v1/zones/70/records')), 'tried');
        }
    },

    'default records are checked when the package is saved' => function () {
        $module = module();
        $saved  = $module->addPackage(['meta' => ['default_records' => "@ A 192.0.2.10\nwww CNAME @"]]);
        same("@ A 192.0.2.10\nwww CNAME @", value($saved, 'default_records'), 'stored');
        foreach ([
            'line 2' => "@ A 192.0.2.10\n@ A nowhere",
            'line 1' => 'www SOA x',
            'needs one' => '@ MX mail.example.com',
            'up to 20' => str_repeat("@ TXT x\n", 21),
        ] as $text => $lines) {
            $module = module();
            same([], $module->addPackage(['meta' => ['default_records' => $lines]]), $lines);
            has($text, json_encode($module->errors()), 'the error');
        }
    },
];

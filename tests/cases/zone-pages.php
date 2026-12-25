<?php

$records = static fn (TestModule $module, ?object $package = null): string => page($module, ['pdns' => 'records', 'zone_id' => 70], $package);
$offers  = static fn (): object => package(['url_redirects' => '2', 'dmarc_reports' => '1', 'query_totals' => '1']);

const REDIRECT = ['id' => 5, 'hostname' => 'shop.example.com', 'zone_id' => 70, 'mode' => 'redirect', 'target_url' => 'https://store.example/a',
                  'status_code' => 301, 'keep_path' => true, 'keep_query' => false, 'enabled' => true];
const NEW_REDIRECT = ['zone_id' => '70', 'host' => 'shop', 'target_url' => 'https://store.example/a', 'status_code' => '301', 'keep_path' => '1'];

/** @param array[] $list */
$redirects = static function (array $list = [REDIRECT]): TestModule {
    $module = clientModule();
    answers(['GET /api/v1/url-redirects' => data($list, ['meta' => ['page' => 1, 'per_page' => 100, 'total' => count($list)]])]);
    foreach ($list as $redirect) {
        answers(['GET /api/v1/url-redirects/' . $redirect['id'] => data($redirect)]);
    }
    // PanelDNS finds a zone by its exact name.
    $zones = TestApi::$answers['GET /api/v1/zones'];
    answers(['GET /api/v1/zones' => static fn (array $call) => isset($call['query']['name']) ? data([]) : $zones]);
    return $module;
};

return [
    // ── Expiry dates and DNSSEC ─────────────────────────────────────────────

    'a zone shows when its domain and certificates expire' => function () use ($records) {
        $module = clientModule();
        $row    = ['zone_id' => 70, 'zone' => 'example.com', 'host' => 'example.com', 'status' => 'ok', 'error' => null];
        answers(['GET /api/v1/zones/70/expiry' => data([
            $row + ['kind' => 'registration', 'expires_at' => '2027-05-01T00:00:00+00:00', 'days_left' => 126],
            ['host' => 'www.example.com'] + $row + ['kind' => 'certificate', 'expires_at' => '2027-01-02T00:00:00+00:00', 'days_left' => 7],
            ['host' => 'old.example.com'] + $row + ['kind' => 'certificate', 'expires_at' => '2026-12-01T00:00:00+00:00', 'days_left' => -24],
            ['host' => 'bad.example.com', 'status' => 'error', 'error' => 'RDAP at 10.0.0.1 failed'] + $row + ['kind' => 'certificate', 'expires_at' => null, 'days_left' => null],
            ['zone_id' => 71, 'host' => 'other.example'] + $row + ['kind' => 'registration', 'expires_at' => '2027-05-01T00:00:00+00:00', 'days_left' => 1],
        ])]);
        $page = preg_replace('/\s+/', ' ', $records($module));
        has('Domain example.com: expires on 2027-05-01 (days left: 126)', $page);
        has('Certificate of www.example.com: <strong>expires on 2027-01-02 (days left: 7)</strong>', $page);
        has('Certificate of old.example.com: <strong>expired on 2026-12-01</strong>', $page);
        has('Certificate of bad.example.com: the date is not known', $page);
        hasNot('RDAP', $page);
        hasNot('other.example', $page);

        // An older PanelDNS.
        hasNot('Expiry Dates', $records(clientModule()));
    },

    'the DS records at the registry can be checked' => function () use ($records) {
        $on = data(['enabled' => true, 'ds_records' => ['1 13 2 AA'], 'disable_pending' => false]);
        foreach ([
            ['matches', false, 'match this zone'], ['mismatch', false, 'do not match this zone'], ['no_ds', false, 'no DS records for this domain yet'],
            ['unknown', false, 'could not be checked'], ['matches', true, 'are still at the registry'], ['no_ds', true, 'are gone'],
        ] as [$status, $going, $text]) {
            $module = clientModule();
            answers(['GET /api/v1/zones/70/dnssec' => $on, 'POST /api/v1/zones/70/dnssec/parent-check' => data(
                ['enabled' => true, 'disable_pending' => $going, 'cds' => ['parent_ds' => ['status' => $status]]])]);
            has('do-dnssec-check', page($module, ['pdns' => 'nameservers', 'zone_id' => 70]));
            has($text, submit($module, 'do-dnssec-check', ['zone_id' => '70']), $status);
        }
        hasNot('do-dnssec-check', page(clientModule(), ['pdns' => 'nameservers', 'zone_id' => 70]), 'a zone without DNSSEC');

        $module = clientModule([RECORD], ['sub_client_id' => 45]);
        submit($module, 'do-dnssec-check', ['zone_id' => '70']);
        same([], TestApi::bodies('POST /api/v1/zones/70/dnssec/parent-check'), 'another customer\'s zone');
    },

    // ── URL redirects ───────────────────────────────────────────────────────

    'the extra pages are off until the package turns them on' => function () use ($records, $redirects, $offers) {
        $module = $redirects();
        foreach (['redirects', 'dmarc', 'queries'] as $page) {
            hasNot("pdns={$page}&", $records($module));
            has("pdns={$page}&amp;zone_id=70", $records($module, $offers()));
            has('not available for this zone', page($module, ['pdns' => $page, 'zone_id' => 70]));
        }
        foreach (['url-redirects', 'dmarc-reports/summary', 'zones/70/query-logs/summary'] as $path) {
            ok(!in_array("/api/v1/{$path}", array_column(TestApi::$sent, 'path'), true), "{$path} was not asked for");
        }
        submit($module, 'do-redirect-create', NEW_REDIRECT);
        submit($module, 'do-redirect-delete', ['zone_id' => '70', 'redirect_id' => '5']);
        ok(array_diff(array_column(TestApi::$sent, 'method'), ['GET']) === [], 'nothing was changed');
    },

    'the redirects of one zone are listed, added, changed and deleted' => function () use ($redirects, $offers) {
        $module = $redirects([REDIRECT, ['id' => 6, 'zone_id' => 71, 'hostname' => 'other.customer.example'] + REDIRECT, ['id' => 7, 'mode' => 'parked', 'hostname' => 'parked.example.com'] + REDIRECT]);
        $page   = page($module, ['pdns' => 'redirects', 'zone_id' => 70, 'edit' => 5], $offers());
        has('https://store.example/a', $page);
        has('parking page', $page);
        hasNot('other.customer.example', $page);
        labelled($page);
        same('70', array_values(array_filter(TestApi::$sent, static fn ($call) => $call['path'] === '/api/v1/url-redirects'))[0]['query']['zone_id'], 'asked for by zone');

        $module = $redirects();
        answers(['POST /api/v1/url-redirects' => [201, ['ok' => true, 'data' => REDIRECT]]]);
        has('Redirect added.', submit($module, 'do-redirect-create', NEW_REDIRECT, $offers()));
        same([['target_url' => 'https://store.example/a', 'status_code' => 301, 'keep_path' => true, 'keep_query' => false,
               'hostname' => 'shop.example.com', 'mode' => 'redirect', 'enabled' => true, 'manage_records' => true]], TestApi::bodies('POST /api/v1/url-redirects'), 'sent');

        $module = $redirects();
        answers(['PATCH /api/v1/url-redirects/5' => data(REDIRECT, ['warnings' => ['PanelDNS could not write to PowerDNS']])]);
        $page = submit($module, 'do-redirect-update', ['redirect_id' => '5', 'target_url' => 'https://b.example/', 'status_code' => '302'] + NEW_REDIRECT, $offers());
        has('its DNS records could not all be changed', $page);
        hasNot('PowerDNS', $page);
        same(['target_url' => 'https://b.example/', 'status_code' => 302, 'keep_path' => true, 'keep_query' => false, 'enabled' => false], TestApi::bodies('PATCH /api/v1/url-redirects/5')[0], 'sent');

        answers(['DELETE /api/v1/url-redirects/5' => [200, ['ok' => true]]]);
        has('Redirect deleted.', submit($module, 'do-redirect-delete', ['zone_id' => '70', 'redirect_id' => '5'], $offers()));
    },

    'a redirect of another zone cannot be changed or deleted' => function () use ($redirects, $offers) {
        foreach ([['zone_id' => 71], ['mode' => 'parked'], ['zone_id' => null]] as $change) {
            $module = $redirects([$change + REDIRECT]);
            foreach (['do-redirect-update', 'do-redirect-delete'] as $action) {
                has('That redirect could not be found', submit($module, $action, ['redirect_id' => '5'] + NEW_REDIRECT, $offers()));
            }
            ok(array_diff(array_column(TestApi::$sent, 'method'), ['GET']) === [], 'nothing was changed');
        }
        // Nor one that is reached through a zone of another customer.
        $module = $redirects();
        answers(['GET /api/v1/zones/70' => data(['sub_client_id' => 45] + ZONE)]);
        has('That zone could not be found', submit($module, 'do-redirect-delete', ['redirect_id' => '5', 'zone_id' => '70'], $offers()));
        ok(!in_array('DELETE', array_column(TestApi::$sent, 'method'), true), 'nothing was deleted');
    },

    'a redirect never lands in a more exact zone of someone else' => function () use ($redirects, $offers) {
        $form = ['host' => 'a.shop.example.com'] + NEW_REDIRECT;

        // shop.example.com is a zone of its own.
        $module = $redirects([]);
        $zones  = TestApi::$answers['GET /api/v1/zones'];
        answers(['GET /api/v1/zones' => static fn (array $call) => ($call['query']['name'] ?? '') === 'shop.example.com'
            ? data([['id' => 90, 'name' => 'shop.example.com', 'sub_client_id' => 45] + ZONE]) : $zones($call)]);
        has('cannot be added to this zone', submit($module, 'do-redirect-create', $form, $offers()));
        same([], TestApi::bodies('POST /api/v1/url-redirects'), 'sent');

        // It cannot be told.
        $module = $redirects([]);
        answers(['GET /api/v1/zones' => static fn (array $call) => isset($call['query']['name']) ? refused(500, 'Down') : $zones($call)]);
        has('cannot be added to this zone', submit($module, 'do-redirect-create', $form, $offers()));
        same([], TestApi::bodies('POST /api/v1/url-redirects'), 'sent');

        // PanelDNS put it elsewhere after all: it is taken away again.
        $module = $redirects([]);
        answers(['POST /api/v1/url-redirects' => [201, ['ok' => true, 'data' => ['zone_id' => 90] + REDIRECT]], 'DELETE /api/v1/url-redirects/5' => [200, ['ok' => true]]]);
        has('cannot be added to this zone', submit($module, 'do-redirect-create', $form, $offers()));
        ok(in_array(['DELETE', '/api/v1/url-redirects/5'], array_map(static fn ($call) => [$call['method'], $call['path']], TestApi::$sent), true), 'deleted');
    },

    'a redirect that cannot be right is refused before PanelDNS is asked' => function () use ($redirects, $offers) {
        foreach ([
            'starts with https' => ['target_url' => 'javascript:alert(1)'], 'full web address' => ['target_url' => 'https://user:pw@store.example/'],
            'web address' => ['target_url' => "https://a.example/\nx"], 'https:// or' => ['target_url' => 'javascript://a.example/%0aalert(1)'], 'back to the same name' => ['target_url' => 'http://SHOP.example.com/x'],
            'Choose a kind' => ['status_code' => '200'], 'name in this zone' => ['host' => '*'], 'letters, digits' => ['host' => 'a_b'],
        ] as $text => $change) {
            $module = $redirects([]);
            has($text, submit($module, 'do-redirect-create', $change + NEW_REDIRECT, $offers()), json_encode($change));
            same([], TestApi::bodies('POST /api/v1/url-redirects'), 'sent');
        }
        $module = $redirects([REDIRECT, ['id' => 6] + REDIRECT]);
        has('used all the redirects of this zone (2)', submit($module, 'do-redirect-create', NEW_REDIRECT, $offers()));
        same([], TestApi::bodies('POST /api/v1/url-redirects'), 'sent');
    },

    // ── DMARC reports and query totals ──────────────────────────────────────

    'DMARC reports are only shown when they are about this zone' => function () use ($offers) {
        $answer = static fn ($zoneId) => data([
            'filters' => ['zone_id' => $zoneId], 'totals' => ['reports' => 3, 'messages' => 1200, 'pass' => 1150, 'fail' => 50],
            'zones' => [['name' => 'secret-other-zone.example']], 'dispositions' => ['none' => 1150, 'quarantine' => 40, 'reject' => 10],
            'top_sources' => [['ip' => '203.0.113.9', 'as_org' => 'Mail <b>Co', 'messages' => 1100, 'pass' => 1090]],
        ]);
        $module = clientModule();
        answers(['GET /api/v1/dmarc-reports/summary' => $answer(70)]);
        $page = page($module, ['pdns' => 'dmarc', 'zone_id' => 70], $offers());
        foreach (['1,200', '1,150', '203.0.113.9', 'Mail &lt;b&gt;Co'] as $text) {
            has($text, $page);
        }
        hasNot('secret-other-zone', $page);
        same('70', end(TestApi::$sent)['query']['zone_id'] ?? null, 'asked for by zone');

        foreach ([71, null] as $zoneId) {
            $module = clientModule();
            answers(['GET /api/v1/dmarc-reports/summary' => $answer($zoneId)]);
            $page = page($module, ['pdns' => 'dmarc', 'zone_id' => 70], $offers());
            has('not available for this zone', $page);
            hasNot('203.0.113.9', $page);
        }
    },

    'query totals never show who asked, or for what name' => function () use ($offers) {
        $module = clientModule();
        answers(['GET /api/v1/zones/70/query-logs/summary' => data([
            'hours' => 24, 'per_minute' => ['totals' => ['queries' => 5000, 'nxdomain' => 40, 'servfail' => 1, 'refused' => 0]],
            'top_types' => [['value' => 'AAAA', 'count' => 3000], ['value' => '198.51.100.7', 'count' => 9]],
            'top_names' => [['value' => '198-51-100-7.example.com', 'count' => 5]], 'clients' => ['198.51.100.7'],
        ])]);
        $page = page($module, ['pdns' => 'queries', 'zone_id' => 70], $offers());
        has('5,000', $page);
        has('AAAA', $page);
        hasNot('198', $page);
        same([], array_values(array_filter(array_column(TestApi::$sent, 'path'), static fn ($path) => str_ends_with($path, '/query-logs'))), 'the log itself is not asked for');

        // Logging is off, or this PanelDNS has none.
        foreach ([refused(403, 'Query logging is switched off for this organisation.', ['reason' => 'query_logs_off']), refused(404, 'Not found.')] as $answer) {
            $module = clientModule();
            answers(['GET /api/v1/zones/70/query-logs/summary' => $answer]);
            $page = page($module, ['pdns' => 'queries', 'zone_id' => 70], $offers());
            has('not available for this zone', $page);
            hasNot('organisation', $page);
        }
        // Another customer's zone.
        $module = clientModule([RECORD], ['sub_client_id' => 45]);
        page($module, ['pdns' => 'queries', 'zone_id' => 70], $offers());
        ok(!in_array('/api/v1/zones/70/query-logs/summary', array_column(TestApi::$sent, 'path'), true), 'not asked for');
    },

    // ── Kept answers ────────────────────────────────────────────────────────

    'the overview is kept for five minutes, for one account, until something changes' => function () {
        $asked  = static fn () => count(array_filter(TestApi::$sent, static fn ($call) => str_ends_with($call['path'], '/summary')));
        $module = clientModule();
        page($module);
        page($module);
        same(1, $asked(), 'one request for two pages');

        // Another account on the same server, in the same session.
        answers(['GET /api/v1/sub-clients/45/summary' => refused(500, 'Down')]);
        has('could not be loaded', page($module, [], null, service(21, ['sub_client_id' => '45'])), 'the other account');
        page($module, [], null, service(21, ['sub_client_id' => '45']));
        ok($asked() >= 3, 'a failure is not kept');

        $before = $asked();
        answers(['DELETE /api/v1/zones/70' => [200, ['ok' => true]]]);
        submit($module, 'do-zone-delete', ['zone_id' => '70']);
        page($module);
        ok($asked() > $before, 'asked again after a change');

        $before = $asked();
        foreach ($_SESSION['paneldns_cache'] as $key => $entry) {
            $_SESSION['paneldns_cache'][$key]['ts'] = time() - 301;
        }
        page($module);
        ok($asked() > $before, 'asked again after five minutes');
        hasNot('SECRETTOKEN', json_encode($_SESSION), 'the session');
    },
];

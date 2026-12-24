<?php

$list = static fn (array $statuses): array => data(
    array_map(static fn ($id, $status) => ['id' => $id, 'status' => $status], array_keys($statuses), $statuses),
    ['meta' => ['page' => 1, 'per_page' => 50, 'total' => count($statuses)]]
);

/** A cancelled service whose deletion date came yesterday. */
$expired = static fn (array $fields = [], array $extra = []): object => service(
    20,
    $fields + ['sub_client_id' => '44', 'grace_period_deadline' => date('Y-m-d', strtotime('-1 day'))],
    'canceled',
    $extra + ['date_canceled' => date('Y-m-d 10:00:00', strtotime('-15 days'))]
);

$tasks = ['paneldns_drift_sync', 'paneldns_grace_expiry'];

return [
    'installing registers both daily tasks' => function () use ($tasks) {
        $module = module();
        $module->install();
        $cron = Loader::$models['CronTasks'];
        same($tasks, array_column($cron->tasks, 'key'), 'tasks');
        same(['module', 'module'], array_column($cron->tasks, 'task_type'), 'type');
        same(['time', 'time'], array_column($cron->tasks, 'type'), 'schedule');
        same(['08:00', '09:00'], array_column($cron->runs, 'time'), 'runs');
    },

    'upgrading from 3.2.x registers them once and leaves staff changes alone' => function () use ($tasks) {
        $module = module();
        $cron   = Loader::$models['CronTasks'];
        $module->upgrade('3.2.4');
        same($tasks, array_column($cron->tasks, 'key'), 'tasks');
        $cron->runs[1]['time'] = '03:00';
        $module->upgrade('3.2.4');
        same(2, count($cron->tasks), 'tasks after a second company');
        same(['03:00', '09:00'], array_column($cron->runs, 'time'), 'runs');

        $module = module();
        $module->upgrade('3.3.0');
        same([], Loader::$models['CronTasks']->tasks, 'tasks when already on 3.3.0');
    },

    'uninstalling removes this company\'s runs, and the tasks with the last one' => function () {
        $module = module();
        $module->install();
        $module->uninstall(9, false);
        same(0, count(Loader::$models['CronTasks']->runs), 'runs');
        same(2, count(Loader::$models['CronTasks']->tasks), 'tasks');
        $module->uninstall(9, true);
        same(0, count(Loader::$models['CronTasks']->tasks), 'tasks after the last');
    },

    'the daily check covers more than one page of services' => function () {
        $module   = module();
        $services = $accounts = [];
        for ($i = 1; $i <= 120; $i++) {
            $services[$i] = service($i, ['sub_client_id' => (string) (1000 + $i)]);
            $accounts[]   = ['id' => 1000 + $i, 'status' => $i === 120 ? 'suspended' : 'active'];
        }
        Loader::$models['Services']->services = $services;
        answers([
            'GET /api/v1/token'       => token(),
            'GET /api/v1/sub-clients' => static fn (array $call) => data(
                array_slice($accounts, 50 * ((int) $call['query']['page'] - 1), 50),
                ['meta' => ['page' => (int) $call['query']['page'], 'per_page' => 50, 'total' => 120]]
            ),
        ]);
        $module->cron('paneldns_drift_sync');
        has('"checked":120', $module->logText());
        same([[120, ['use_module' => 'false']]], Loader::$models['Services']->suspended, 'suspended in Blesta');
    },

    'the daily check only ever tightens, and leaves cancelled services alone' => function () use ($list) {
        $module = module();
        Loader::$models['Services']->services = [
            1 => service(1, ['sub_client_id' => '11'], 'suspended'),
            2 => service(2, ['sub_client_id' => '12'], 'canceled'),
            3 => service(3, ['sub_client_id' => '13', 'grace_period_deadline' => '2026-12-31']),
            4 => service(4, ['sub_client_id' => '14'], 'active', ['module_row_id' => 2]),
        ];
        answers([
            'GET /api/v1/token'          => token(),
            'GET /api/v1/sub-clients'    => $list([11 => 'active', 12 => 'active', 13 => 'active', 14 => 'suspended']),
            'PATCH /api/v1/sub-clients/11' => data(['id' => 11]),
        ]);
        $module->cron('paneldns_drift_sync');
        same([['status' => 'suspended']], TestApi::bodies('PATCH /api/v1/sub-clients/11'), 'suspended again in PanelDNS');
        same([], TestApi::bodies('PATCH /api/v1/sub-clients/12'), 'the cancelled one');
        same([], Loader::$models['Services']->suspended, 'suspended in Blesta');
        same('', field(Loader::$models['Services']->services[3], 'grace_period_deadline'), 'a live service has no deletion date');
    },

    'the daily check flags one missing sub-client, and none when most are missing' => function () use ($list) {
        $module = module();
        Loader::$models['Services']->services = [
            1 => service(1, ['sub_client_id' => '11']), 2 => service(2, ['sub_client_id' => '12']),
        ];
        answers(['GET /api/v1/token' => token(), 'GET /api/v1/sub-clients' => $list([12 => 'active'])]);
        $module->cron('paneldns_drift_sync');
        same(date('Y-m-d'), field(Loader::$models['Services']->services[1], 'drift_not_found'), 'flag');
        same('active', Loader::$models['Services']->services[1]->status, 'status');

        $module = module();
        foreach ([1, 2, 3, 4] as $i) {
            Loader::$models['Services']->services[$i] = service($i, ['sub_client_id' => "1{$i}"]);
        }
        answers(['GET /api/v1/token' => token(), 'GET /api/v1/sub-clients' => $list([])]);
        $module->cron('paneldns_drift_sync');
        same(null, field(Loader::$models['Services']->services[1], 'drift_not_found'), 'flag');
        has('right PanelDNS organisation', $module->logText());
    },

    'the daily check logs an expiring token' => function () {
        $module = module();
        answers(['GET /api/v1/token' => token(['days_left' => 5])]);
        $module->cron('paneldns_drift_sync');
        has('expires in 5 days', $module->logText());
    },

    'an ended grace period deletes the sub-client once' => function () use ($expired) {
        $module = module();
        Loader::$models['Services']->services = [20 => $expired()];
        answers(['DELETE /api/v1/sub-clients/44' => [204, '']]);
        $module->cron('paneldns_grace_expiry');
        $module->cron('paneldns_grace_expiry');
        same(1, count(TestApi::bodies('DELETE /api/v1/sub-clients/44')), 'deletes');
    },

    'nothing is deleted unless the service is still cancelled and due' => function () use ($expired) {
        $cases = [
            'restored'                       => [20 => (static function () use ($expired) { $s = $expired(); $s->status = 'active'; return $s; })()],
            'suspended'                      => [20 => (static function () use ($expired) { $s = $expired(); $s->status = 'suspended'; return $s; })()],
            'not due yet'                    => [20 => $expired(['grace_period_deadline' => date('Y-m-d', strtotime('+1 day'))])],
            'no date'                        => [20 => $expired(['grace_period_deadline' => ''])],
            'a broken date'                  => [20 => $expired(['grace_period_deadline' => '0'])],
            'a date before the cancellation' => [20 => $expired([], ['date_canceled' => date('Y-m-d H:i:s')])],
            'on another server'              => [20 => $expired([], ['module_row_id' => 2])],
            'used by a live service'         => [20 => $expired(), 21 => service(21, ['sub_client_id' => '44'])],
        ];
        foreach ($cases as $name => $services) {
            $module = module();
            Loader::$models['Services']->services = $services;
            $module->cron('paneldns_grace_expiry');
            same([], TestApi::$sent, $name);
        }
    },

    'a service restored while the task runs is not deleted' => function () use ($expired) {
        $module   = module();
        $services = Loader::$models['Services'];
        $services->services = [
            20 => $expired(),
            22 => (static function () use ($expired) { $s = $expired(['sub_client_id' => '45']); $s->id = 22; return $s; })(),
        ];
        answers([
            // Restored in Blesta after the list was read, before its turn.
            'DELETE /api/v1/sub-clients/44' => static function () use ($services) {
                $services->services[22]->status = 'active';
                return [204, ''];
            },
            'DELETE /api/v1/sub-clients/45' => [204, ''],
        ]);
        $module->cron('paneldns_grace_expiry');
        same(1, count(TestApi::bodies('DELETE /api/v1/sub-clients/44')), 'the cancelled one');
        same(0, count(TestApi::bodies('DELETE /api/v1/sub-clients/45')), 'the restored one');
    },

    'a failed delete is tried again next time' => function () use ($expired) {
        $module = module();
        Loader::$models['Services']->services = [20 => $expired()];
        answers(['DELETE /api/v1/sub-clients/44' => refused(502, 'Zone could not be removed')]);
        $module->cron('paneldns_grace_expiry');
        answers(['DELETE /api/v1/sub-clients/44' => [204, '']]);
        $module->cron('paneldns_grace_expiry');
        same(2, count(TestApi::bodies('DELETE /api/v1/sub-clients/44')), 'deletes');
        same('', field(Loader::$models['Services']->services[20], 'grace_period_deadline'), 'date');
    },
];

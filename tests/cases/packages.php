<?php

return [
    'the package options are saved' => function () {
        $module = module();
        $meta   = $module->addPackage(['meta' => [
            'zone_limit' => '5', 'max_records' => '100', 'dns_server_id' => '3', 'ns1_hostname' => 'ns1.host.example', 'grace_period' => ' 14 ',
        ]]);
        same(false, $module->errors(), 'errors');
        same(['5', '100', '3', 'ns1.host.example', '14', ''], array_map(
            static fn ($key) => value($meta, $key),
            ['zone_limit', 'max_records', 'dns_server_id', 'ns1_hostname', 'grace_period', 'soa_email']
        ), 'options');
        same($meta, $module->editPackage(package(), ['meta' => [
            'zone_limit' => '5', 'max_records' => '100', 'dns_server_id' => '3', 'ns1_hostname' => 'ns1.host.example', 'grace_period' => '14',
        ]]), 'the edited package');
    },

    'the package form shows what was saved and what was typed' => function () {
        $module = module();
        $values = static function ($vars) use ($module): array {
            $values = [];
            foreach ($module->getPackageFields($vars)->getFields() as $label) {
                $field = $label->fields[0];
                $values[$field->params['name']] = $field->params['value'];
            }
            return $values;
        };
        same('7', $values(package(['zone_limit' => '7']))['meta[zone_limit]'], 'a stored package');
        same('30', $values((object) ['meta' => ['grace_period' => '30']])['meta[grace_period]'], 'the posted form');
        same('0', $values(null)['meta[grace_period]'], 'a new package');
    },

    'bad package options are refused' => function () {
        foreach (['zone_limit' => '-1', 'max_records' => 'many', 'dns_server_id' => '0', 'grace_period' => '366', 'ns2_hostname' => 'a b', 'soa_email' => 'x'] as $key => $value) {
            $module = module();
            same([], $module->addPackage(['meta' => [$key => $value]]), $key);
            ok($module->errors() !== false, "{$key} reported");
        }
    },

    'the package limits reach PanelDNS when a service changes package' => function () {
        $module = module();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44])]);
        $module->changeServicePackage(package(), package(['zone_limit' => '9', 'max_records' => '50']), service(20, ['sub_client_id' => '44']));
        same([['zone_limit' => 9, 'max_records' => 50]], TestApi::bodies('PATCH /api/v1/sub-clients/44'), 'sent');
        same(false, $module->errors(), 'errors');
    },
];

<?php

/** Give package 3 the two options that add to its limits, plus one the customer can type into. */
$options = static function (string $type = 'quantity'): void {
    $values = $type === 'quantity'
        ? [(object) ['id' => 1, 'value' => null, 'min' => '0', 'max' => '50', 'step' => '5']]
        : [(object) ['id' => 1, 'value' => '0'], (object) ['id' => 2, 'value' => '10']];
    Loader::$models['PackageOptions']->options[3] = [
        (object) ['id' => 11, 'name' => 'extra_zones', 'type' => $type, 'values' => $values],
        (object) ['id' => 12, 'name' => 'extra_records', 'type' => $type, 'values' => $values],
    ];
};

/** Activate a service with the given options and return the limits PanelDNS was sent. */
$ordered = static function (TestModule $module, array $chosen, array $meta): array {
    answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => data(['id' => 44])]);
    $module->addService(package($meta), ['use_module' => 'true', 'client_id' => 5, 'configoptions' => $chosen]);
    same(false, $module->errors(), 'errors');
    $sent = TestApi::bodies('POST /api/v1/sub-clients')[0];
    return [$sent['zone_limit'], $sent['max_records']];
};

$stored = static fn (string $name, string $type, $value, $qty) => (object) ['option_name' => $name, 'option_type' => $type, 'option_value' => $value, 'qty' => $qty];

return [
    'options add to the package\'s limits' => function () use ($options, $ordered) {
        $module = module();
        $options();
        same([15, 105], $ordered($module, ['extra_zones' => '10', 'extra_records' => '5'], ['zone_limit' => '5', 'max_records' => '100']), 'quantity');

        $module = module();
        $options('select');
        same([15, 100], $ordered($module, ['extra_zones' => '10'], ['zone_limit' => '5', 'max_records' => '100']), 'select');

        $module = module();
        $options();
        same([0, 100], $ordered($module, ['extra_zones' => '10'], ['zone_limit' => '0', 'max_records' => '100']), 'the reseller\'s plan limit stays that');
    },

    'only a value Blesta has for the option counts' => function () use ($options, $ordered) {
        foreach ([
            'quantity' => ['55', '7', '-5', '1e1', '10 ', ['10'], '', null],
            'select'   => ['9999', '5', '-10', '10.0'],
            'text'     => ['10'],
            'textarea' => ['10'],
        ] as $type => $typed) {
            foreach ($typed as $value) {
                $module = module();
                $options($type === 'text' || $type === 'textarea' ? 'select' : $type);
                foreach (Loader::$models['PackageOptions']->options[3] as $option) {
                    $option->type = $type;
                }
                same([5, 100], $ordered($module, ['extra_zones' => $value], ['zone_limit' => '5', 'max_records' => '100']), $type . ' ' . json_encode($value));
            }
        }
        // An option the package does not have.
        $module = module();
        same([5, 100], $ordered($module, ['extra_zones' => '10'], ['zone_limit' => '5', 'max_records' => '100']), 'no such option');
    },

    'the sum stays within what PanelDNS accepts' => function () use ($options, $ordered) {
        $module = module();
        $options();
        same([10000, 100000], $ordered($module, ['extra_zones' => '50', 'extra_records' => '50'], ['zone_limit' => '9990', 'max_records' => '99990']), 'limits');
    },

    'changing the options of a service changes its limits and nothing else' => function () use ($options) {
        $service = service(20, ['sub_client_id' => '44']);
        $module  = module();
        $options();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44])]);
        $package = package(['zone_limit' => '5', 'max_records' => '100']);

        same(null, $module->editService($package, $service, ['configoptions' => ['extra_zones' => '20']]), 'fields are kept');
        same(null, $module->editService($package, $service, ['configoptions' => []]), 'fields are kept');
        same([['zone_limit' => 25, 'max_records' => 100], ['zone_limit' => 5, 'max_records' => 100]], TestApi::bodies('PATCH /api/v1/sub-clients/44'), 'sent');
        same(['PATCH', 'PATCH'], array_column(TestApi::$sent, 'method'), 'nothing is deleted');

        // An edit that is not about the options, or that leaves the module out.
        TestApi::$sent = [];
        $module->editService($package, $service, ['sub_client_email' => 'x@customer.example']);
        $module->editService($package, $service, ['configoptions' => ['extra_zones' => '20'], 'use_module' => 'false']);
        same([], TestApi::$sent, 'requests');

        // A package without such options.
        Loader::$models['PackageOptions']->options = [];
        $module->editService($package, $service, ['configoptions' => ['disk' => '20']]);
        same([], TestApi::$sent, 'requests');
    },

    'extras survive a package change and a restored service' => function () use ($options, $stored) {
        $extras = ['options' => [$stored('extra_zones', 'quantity', null, '10'), $stored('extra_records', 'text', '5000', null)]];
        $module = module();
        $options();
        answers(['PATCH /api/v1/sub-clients/44' => data(['id' => 44])]);
        $module->changeServicePackage(package(), package(['zone_limit' => '9', 'max_records' => '50']), service(20, ['sub_client_id' => '44'], 'active', $extras));
        // The new package here has no such option.
        $module->changeServicePackage(package(), package(['zone_limit' => '9', 'max_records' => '50'], ['id' => 4]), service(20, ['sub_client_id' => '44'], 'active', $extras));
        same([['zone_limit' => 19, 'max_records' => 50], ['zone_limit' => 9, 'max_records' => 50]], TestApi::bodies('PATCH /api/v1/sub-clients/44'), 'sent');

        $module = module();
        answers(['GET /api/v1/licence-status' => SUBSCRIBED, 'POST /api/v1/sub-clients' => data(['id' => 46]), 'PATCH /api/v1/sub-clients/44' => refused(404, 'Not found.')]);
        $module->uncancelService(package(['zone_limit' => '5']), service(20, ['sub_client_id' => '44', 'sub_client_email' => 'a@customer.example'], 'canceled', $extras));
        same(15, TestApi::bodies('POST /api/v1/sub-clients')[0]['zone_limit'], 'the new sub-client');
    },

    'options.json has the options the module knows, free until staff price them' => function () {
        $file = json_decode((string) file_get_contents(PANELDNS_MODULE_DIR . '/options.json'), true, 512, JSON_THROW_ON_ERROR);
        same(['extra_zones', 'extra_records'], array_column($file['options'], 'name'), 'names');
        $source = (string) file_get_contents(PANELDNS_MODULE_DIR . '/paneldns.php');
        foreach ($file['options'] as $option) {
            has("'{$option['name']}' =>", $source);
            same('quantity', $option['type'], 'type');
            same(['0.0000'], array_unique(array_column($option['values'][0]['pricing'], 'price')), 'price');
        }
    },
];

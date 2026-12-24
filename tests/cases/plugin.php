<?php

/** An event as Blesta gives it to a plugin. */
$event = static fn (string $name, array $params): object => new class($name, $params) {
    public function __construct(private string $name, private array $params)
    {
    }

    public function getName()
    {
        return $this->name;
    }

    public function getParams()
    {
        return $this->params;
    }
};

/** What a registrar module answers. */
final class FakeRegistrar
{
    public string $domain = 'New-Domain.example';

    public function getServiceDomain($service)
    {
        return $this->domain;
    }
}

/**
 * Client 5 with an active domain (service 30) and an active PanelDNS service (20).
 *
 * @return array{PaneldnsDomainsPlugin, TestModule}
 */
$blesta = static function (array $meta = ['domain_zones' => '1'], array $domain = [], array $dns = []): array {
    $module = module();
    $models = Loader::$models;
    $models['ModuleManager']->modules   = [9 => (object) ['id' => 9, 'class' => 'paneldns', 'type' => 'generic'], 8 => (object) ['id' => 8, 'class' => 'namesilo', 'type' => 'registrar']];
    $models['ModuleManager']->instances = [9 => $module, 8 => new FakeRegistrar()];
    $models['Packages']->packages       = [3 => package($meta, ['module_id' => 9])];
    $models['Services']->services       = [
        20 => (object) ($dns + (array) service(20, ['sub_client_id' => '44'], 'active', ['package' => (object) ['id' => 3, 'module_id' => 9]])),
        30 => (object) ($domain + (array) service(30, ['domain' => 'x'], 'active', ['package' => (object) ['id' => 7, 'module_id' => 8]])),
    ];
    answers(['POST /api/v1/zones' => [201, ['ok' => true, 'data' => ZONE]]]);
    return [new PaneldnsDomainsPlugin(), $module];
};
$added = ['service_id' => 30, 'vars' => ['status' => 'active']];

return [
    'the plugin says what it is and which events it wants' => function () use ($blesta) {
        [$plugin] = $blesta();
        has('PanelDNS', $plugin->getName());
        has('per package', $plugin->getDescription());
        foreach ($plugin->getEvents() as $wanted) {
            ok(in_array($wanted['event'], ['Services.addAfter', 'Services.editAfter'], true), $wanted['event']);
            ok(method_exists($plugin, $wanted['callback'][1]), 'its method');
        }
        same(2, count($plugin->getEvents()), 'events');
    },

    'a new domain gets a zone in the same customer\'s DNS service' => function () use ($blesta, $event, $added) {
        foreach ([
            ['Services.addAfter', $added],
            ['Services.editAfter', $added + ['old_service' => (object) ['status' => 'pending']]],
            ['Services.editAfter', $added + ['old_service' => (object) ['status' => 'in_review']]],
        ] as [$name, $params]) {
            [$plugin, $module] = $blesta();
            $plugin->addZone($event($name, $params));
            same([['name' => 'new-domain.example', 'sub_client_id' => 44]], TestApi::bodies('POST /api/v1/zones'), $name);
            same([], $plugin->testErrors, 'errors');
            has('Zone new-domain.example for service #20: created', $module->logText(), 'the log');
        }
    },

    'the plugin does nothing unless every condition holds' => function () use ($blesta, $event, $added) {
        $addAfter = $event('Services.addAfter', $added);
        $cases    = [
            'the package option is off'      => [$blesta([]), $addAfter],
            'the event is not an activation' => [$blesta(), $event('Services.addAfter', ['service_id' => 30, 'vars' => ['status' => 'pending']])],
            'an edit of an active domain'    => [$blesta(), $event('Services.editAfter', $added + ['old_service' => (object) ['status' => 'active']])],
            'an edit without the old state'  => [$blesta(), $event('Services.editAfter', $added)],
        ];
        foreach ([
            'the domain is not active in Blesta'  => [['domain_zones' => '1'], ['status' => 'pending'], []],
            'the domain is being cancelled'       => [['domain_zones' => '1'], ['date_canceled' => '2027-01-01 00:00:00'], []],
            'the domain is another client\'s'     => [['domain_zones' => '1'], ['client_id' => 6], []],
            'the service is not a domain'         => [['domain_zones' => '1'], ['package' => (object) ['id' => 7, 'module_id' => 9]], []],
            'the DNS service is suspended'        => [['domain_zones' => '1'], [], ['status' => 'suspended']],
            'the DNS service has no sub-client'   => [['domain_zones' => '1'], [], ['fields' => []]],
            'the DNS service is another module\'s' => [['domain_zones' => '1'], [], ['package' => (object) ['id' => 3, 'module_id' => 8]]],
        ] as $what => $setting) {
            $cases[$what] = [$setting, $addAfter];
        }
        foreach ($cases as $what => [$setting, $sent]) {
            // The first four were made before the others reset Blesta, so make each again.
            [$plugin] = is_object($setting[0]) ? $blesta($what === 'the package option is off' ? [] : ['domain_zones' => '1']) : $blesta(...$setting);
            $plugin->addZone($sent);
            same([], TestApi::$sent, $what);
            same([], $plugin->testErrors, 'errors');
        }
    },

    'a failure never reaches the domain\'s own order' => function () use ($blesta, $event, $added) {
        [$plugin, $module] = $blesta();
        answers(['POST /api/v1/zones' => refused(409, 'Zone exists.')]);
        $plugin->addZone($event('Services.addAfter', $added));
        has('HTTP 409 Zone exists.', $module->logText(), 'the log');
        same(false, $module->errors(), 'errors on the module');

        [$plugin, $module] = $blesta();
        Loader::$models['ModuleManager']->instances[8]->domain = 'not a domain';
        $plugin->addZone($event('Services.addAfter', $added));
        same([], TestApi::$sent, 'requests for a bad name');

        [$plugin] = $blesta();
        unset(Loader::$models['ModuleManager']->instances[8]);
        $plugin->addZone($event('Services.addAfter', $added));
        same(1, count($plugin->testErrors), 'logged');

        // A tab address that names the method cannot run it: a tab gets the request, not a name.
        $refused = false;
        try {
            $module->addZoneForDomain(package(['domain_zones' => '1']), service(20, ['sub_client_id' => '44']), ...[['x' => 'y'], []]);
        } catch (TypeError $e) {
            $refused = true;
        }
        ok($refused, 'called as a tab');
    },
];

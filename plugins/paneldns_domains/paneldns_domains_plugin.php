<?php
/**
 * PanelDNS Domains (DOMAIN-ZONE-01): when a domain service becomes active, add a zone for it
 * to the same customer's PanelDNS service.
 *
 * It does nothing until a PanelDNS package has "Zones for New Domains" ticked, and it only
 * ever adds: it never changes or deletes a zone, a domain or a service.
 *
 * Written after:
 *   https://docs.blesta.com/developers/plugins/getting-started
 *   https://docs.blesta.com/developers/events/event-handlers (Services.addAfter, Services.editAfter)
 *   https://github.com/blesta/plugin-domains (which services are domains, and their names)
 */
class PaneldnsDomainsPlugin extends Plugin
{
    public function __construct()
    {
        Loader::loadComponents($this, ['Input']);
        Language::loadLang('paneldns_domains_plugin', null, dirname(__FILE__) . DS . 'language' . DS);
        $this->loadConfig(dirname(__FILE__) . DS . 'config.json');
    }

    /** A domain is added active, or an order of one is activated later. */
    public function getEvents()
    {
        return [
            ['event' => 'Services.addAfter', 'callback' => ['this', 'addZone']],
            ['event' => 'Services.editAfter', 'callback' => ['this', 'addZone']],
        ];
    }

    /**
     * Nothing here may get in the way of the domain's own order, so every failure ends here.
     *
     * @param Blesta\Core\Util\Events\Common\EventInterface $event
     */
    public function addZone($event)
    {
        try {
            $params = (array) $event->getParams();
            if ($this->isActivation($event->getName(), $params)) {
                Loader::loadModels($this, ['Services', 'ModuleManager', 'Packages']);
                $this->addZoneFor((int) ($params['service_id'] ?? 0));
            }
        } catch (Throwable $e) {
            try {
                $this->getFromContainer('logger')->error('PanelDNS Domains: ' . $e->getMessage());
            } catch (Throwable $ignored) {
                // There is nowhere left to say so.
            }
        }
    }

    /** Any other edit of a domain service, such as a renewal, is not a new domain. */
    private function isActivation($name, array $params): bool
    {
        if (($params['vars']['status'] ?? '') !== 'active') {
            return false;
        }
        return $name === 'Services.addAfter'
            || in_array($params['old_service']->status ?? '', ['pending', 'in_review'], true);
    }

    private function addZoneFor(int $serviceId): void
    {
        // What Blesta has stored now decides, not what came with the event.
        $domainService = $serviceId > 0 ? $this->Services->get($serviceId) : false;
        if (!is_object($domainService) || ($domainService->status ?? '') !== 'active'
            || !empty($domainService->date_canceled) || (int) ($domainService->client_id ?? 0) <= 0) {
            return;
        }
        $registrar = $this->moduleOf($domainService);
        if (!$registrar || ($registrar->type ?? '') !== 'registrar') {
            return;
        }

        [$dnsService, $package] = $this->dnsServiceOf((int) $domainService->client_id);
        if ($dnsService === null) {
            return;
        }

        $domain = $this->ModuleManager->moduleRpc(
            (int) $registrar->id,
            'getServiceDomain',
            [$domainService],
            (int) ($domainService->module_row_id ?? 0)
        );
        if (is_string($domain) && $domain !== '') {
            // The module checks the name and the package again, and logs what came of it.
            $this->ModuleManager->moduleRpc(
                (int) $package->module_id,
                'addZoneForDomain',
                [$package, $dnsService, $domain],
                (int) $dnsService->module_row_id
            );
        }
    }

    /**
     * The customer's oldest active PanelDNS service whose package adds zones for new domains.
     *
     * @return array{?object, ?object} the service and its package
     */
    private function dnsServiceOf(int $clientId): array
    {
        $services = $this->Services->getAll(['date_added' => 'ASC'], true, ['client_id' => $clientId, 'status' => 'active']);
        foreach (is_array($services) ? $services : [] as $listed) {
            // A list entry may come without its fields.
            $service = $this->Services->get((int) $listed->id);
            if (!is_object($service) || (int) ($service->client_id ?? 0) !== $clientId || ($service->status ?? '') !== 'active'
                || ($this->moduleOf($service)->class ?? '') !== 'paneldns') {
                continue;
            }
            $package = $this->Packages->get((int) $service->package->id);
            if (is_object($package) && (string) ($package->meta->domain_zones ?? '') === '1') {
                return [$service, $package];
            }
        }
        return [null, null];
    }

    private function moduleOf(object $service): ?object
    {
        $module = $this->ModuleManager->get((int) ($service->package->module_id ?? 0), false, false);
        return is_object($module) ? $module : null;
    }
}

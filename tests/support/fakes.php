<?php
/**
 * A PanelDNS that answers from a list, and the Blesta models the module uses.
 */

require_once PANELDNS_MODULE_DIR . '/apis/PanelDnsApi.php';

/** The real API client with only the network replaced. */
final class TestApi extends PanelDnsApi
{
    /** @var array<string, string[]> host => addresses */
    public static array $dns = ['panel.example' => ['93.184.215.14']];
    /** @var array<string, array|Closure> "METHOD /path" => [status, body] */
    public static array $answers = [];
    /** @var array<int, array{method: string, path: string, query: array, body: mixed, opts: array}> */
    public static array $sent = [];

    public static function reset(): void
    {
        self::$dns     = ['panel.example' => ['93.184.215.14']];
        self::$answers = [];
        self::$sent    = [];
    }

    protected function resolveHost(string $host): array
    {
        return self::$dns[$host] ?? [];
    }

    protected function send(array $opts): array
    {
        $method = $opts[CURLOPT_CUSTOMREQUEST];
        $path   = (string) parse_url($opts[CURLOPT_URL], PHP_URL_PATH);
        parse_str((string) parse_url($opts[CURLOPT_URL], PHP_URL_QUERY), $query);
        $call = [
            'method' => $method, 'path' => $path, 'query' => $query,
            'body'   => json_decode($opts[CURLOPT_POSTFIELDS] ?? 'null', true), 'opts' => $opts,
        ];
        self::$sent[] = $call;

        $answer = self::$answers["{$method} {$path}"] ?? [404, ['ok' => false, 'error' => 'Not found.']];
        if ($answer instanceof Closure) {
            $answer = $answer($call);
        }
        if ($answer[0] === 0) {
            return ['raw' => '', 'status' => 0, 'error' => 'Connection timed out'];
        }
        return ['raw' => is_string($answer[1]) ? $answer[1] : json_encode($answer[1]), 'status' => $answer[0], 'error' => ''];
    }

    /** The bodies sent to one endpoint. */
    public static function bodies(string $methodAndPath): array
    {
        $bodies = [];
        foreach (self::$sent as $call) {
            if ("{$call['method']} {$call['path']}" === $methodAndPath) {
                $bodies[] = $call['body'];
            }
        }
        return $bodies;
    }
}

final class Redirected extends Exception
{
}

final class FileSent extends Exception
{
    public function __construct(public string $filename, public string $body)
    {
        parent::__construct($filename);
    }
}

/** The documented part of Blesta's Services model that the module uses. */
final class FakeServices
{
    /** @var array<int, object> */
    public array $services = [];
    /** @var array[] */
    public array $suspended = [];
    public bool $searchFails = false;

    public function get($service_id)
    {
        // A copy, as a real read is.
        return isset($this->services[$service_id]) ? unserialize(serialize($this->services[$service_id])) : false;
    }

    public function getAll($order_by = ['date_added' => 'DESC'], $children = true, array $filters = [], array $formatted_filters = [])
    {
        $status = $filters['status'] ?? 'active';
        $found  = [];
        foreach ($this->services as $service) {
            if (($status === 'all' || $service->status === $status)
                && (int) $service->client_id === (int) ($filters['client_id'] ?? $service->client_id)
                && $service->module_row_id === ($formatted_filters['services.module_row_id'] ?? $service->module_row_id)) {
                $found[] = $this->get($service->id);
            }
        }
        return $found;
    }

    public function searchServiceFields($module_id, $key, $value)
    {
        if ($this->searchFails) {
            throw new RuntimeException('Database unavailable');
        }
        return array_values(array_filter($this->services, static fn ($s) => field($s, $key) === $value));
    }

    public function editField($service_id, array $vars)
    {
        foreach ($this->services[$service_id]->fields as $field) {
            if ($field->key === $vars['key']) {
                $field->value = $vars['value'];
            }
        }
    }

    public function addField($service_id, array $vars)
    {
        $this->services[$service_id]->fields[] = (object) ['key' => $vars['key'], 'value' => $vars['value'], 'encrypted' => 0];
    }

    public function suspend($service_id, array $vars = [])
    {
        $this->suspended[] = [$service_id, $vars];
        $this->services[$service_id]->status = 'suspended';
    }

    public function errors()
    {
        return false;
    }
}

final class FakeCronTasks
{
    /** @var array<int, array> */
    public array $tasks = [];
    /** @var array<int, array> */
    public array $runs = [];

    public function add(array $vars)
    {
        $id = count($this->tasks) + 1;
        $this->tasks[$id] = $vars;
        return $id;
    }

    public function getByKey($key, $dir = null, $task_type = 'system')
    {
        foreach ($this->tasks as $id => $task) {
            if ($task['key'] === $key && $task['dir'] === $dir && $task['task_type'] === $task_type) {
                return (object) (['id' => $id] + $task);
            }
        }
        return false;
    }

    public function addTaskRun($task_id, array $vars)
    {
        $id = count($this->runs) + 1;
        $this->runs[$id] = ['task_id' => $task_id] + $vars;
        return $id;
    }

    public function getTaskRunByKey($key, $dir = null, $system = false, $task_type = 'system')
    {
        $task = $this->getByKey($key, $dir, $task_type);
        foreach ($this->runs as $id => $run) {
            if ($task && $run['task_id'] === $task->id) {
                return (object) ['task_run_id' => $id];
            }
        }
        return false;
    }

    public function deleteTask($task_id, $task_type, $dir)
    {
        unset($this->tasks[$task_id]);
        $this->runs = array_filter($this->runs, static fn ($run) => $run['task_id'] !== $task_id);
    }

    public function deleteTaskRun($task_run_id)
    {
        unset($this->runs[$task_run_id]);
    }
}

/** https://source-docs.blesta.com/classes/PackageOptions.html */
final class FakePackageOptions
{
    /** @var array<int, object[]> package ID => its options, each with its `values` */
    public array $options = [];

    public function getByPackageId($package_id)
    {
        return $this->options[$package_id] ?? [];
    }

    public function getValues($option_id)
    {
        foreach (array_merge(...array_values($this->options)) as $option) {
            if ($option->id === $option_id) {
                return $option->values;
            }
        }
        return [];
    }
}

final class FakePackages
{
    /** @var array<int, object> */
    public array $packages = [];

    public function get($package_id)
    {
        return $this->packages[$package_id] ?? false;
    }
}

/** https://source-docs.blesta.com/classes/ModuleManager.html */
final class FakeModuleManager
{
    /** @var array<int, object> module ID => {id, class, type} */
    public array $modules = [];
    /** @var array<int, object> module ID => what runs its methods */
    public array $instances = [];
    /** @var array[] */
    public array $calls = [];

    public function get($module_id, $rows = true, $groups = true)
    {
        return $this->modules[$module_id] ?? false;
    }

    public function moduleRpc($module_id, $method, $params = null, $module_row_id = null)
    {
        $this->calls[] = [$module_id, $method, $module_row_id];
        return $this->instances[$module_id]->$method(...(array) $params);
    }
}

final class FakeClients
{
    public function get($client_id, $get_settings = true)
    {
        return (object) ['email' => 'client@customer.example', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'company' => ''];
    }
}

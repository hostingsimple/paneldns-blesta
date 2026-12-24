<?php
/**
 * Stand-ins for the Blesta classes the module uses, so it can be tested without Blesta.
 *
 * Blesta's core is not public. Names, argument order and VISIBILITY here follow what Blesta
 * publishes, because a stub looser than the real class hides real faults (a public
 * Module::log() hid that the API client could not call it):
 *
 *   Module            https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/modules/create.md
 *                     https://docs.blesta.com/developers/modules/module-methods
 *   Services          https://source-docs.blesta.com/classes/Services.html
 *   CronTasks         https://source-docs.blesta.com/classes/CronTasks.html
 *   Input             https://github.com/phillipsdata/minphp-input/blob/HEAD/src/Input.php
 *   Form              https://github.com/phillipsdata/minphp-form/blob/HEAD/src/Form.php
 *   View, Loader      https://github.com/phillipsdata/minphp-bridge
 *   Plugin            https://github.com/blesta/extension-dev-kit/blob/HEAD/reference/plugins/create.md
 *
 * Anything these do not cover throws, so a call to a method Blesta does not have fails a test.
 */

namespace {

defined('DS') || define('DS', DIRECTORY_SEPARATOR);

final class Configure
{
    /** @var array<string, mixed> */
    public static array $values = [];

    public static function get($name)
    {
        return self::$values[$name] ?? null;
    }

    public static function set($name, $value)
    {
        self::$values[$name] = $value;
    }

    public static function load($file, $config_dir = null)
    {
        include $config_dir . $file . '.php';
    }
}

final class Language
{
    /** @var array<string, string> */
    public static array $text = [];
    /** @var string[] keys that were asked for and do not exist */
    public static array $missing = [];

    public static function loadLang($lang_file, $language = null, $lang_dir = '')
    {
        $lang = [];
        include $lang_dir . ($language ?? 'en_us') . DS . $lang_file . '.php';
        self::$text = $lang + self::$text;
    }

    public static function _($lang_key, $return = false, ...$args)
    {
        if (!isset(self::$text[$lang_key])) {
            self::$missing[] = (string) $lang_key;
        }
        $text = self::$text[$lang_key] ?? (string) $lang_key;
        $text = $args === [] ? $text : vsprintf($text, $args);
        if ($return) {
            return $text;
        }
        echo $text;
    }
}

final class Loader
{
    /** @var array<string, object> the models a test provides */
    public static array $models = [];

    public static function loadComponents(&$parent, $components)
    {
        foreach ((array) $components as $name) {
            $parent->$name = match ($name) {
                'Input'  => new Input(),
                'Record' => new stdClass(),
            };
        }
    }

    public static function loadModels(&$parent, $models)
    {
        foreach ((array) $models as $name) {
            $parent->$name = self::$models[$name] ?? throw new RuntimeException("No {$name} model in this test");
        }
    }

    /** As the bridge does: a helper given to an object is also given to its view. */
    public static function loadHelpers(&$parent, $helpers)
    {
        foreach ((array) $helpers as $name) {
            $helper = new $name();
            $parent->$name = $helper;
            if (isset($parent->view) && $parent->view instanceof View) {
                $parent->view->$name = $helper;
            }
        }
    }

    public static function load($file)
    {
        require_once $file;
    }
}

final class Input
{
    private array $rules = [];
    private array|false $errors = false;

    public function setRules($rules)
    {
        $this->rules = $rules;
    }

    public function setErrors($errors)
    {
        $this->errors = $errors;
    }

    public function errors()
    {
        return $this->errors;
    }

    public function isEmail($str)
    {
        return filter_var($str, FILTER_VALIDATE_EMAIL) !== false;
    }

    public function isEmpty($str)
    {
        return $str === null || $str === '';
    }

    public function matches($str, $regex)
    {
        return preg_match($regex, (string) $str) === 1;
    }

    public function maxLength($str, $length)
    {
        return mb_strlen((string) $str) <= $length;
    }

    public function between($value, $min, $max, $inclusive = true)
    {
        return $inclusive ? $value >= $min && $value <= $max : $value > $min && $value < $max;
    }

    /** Supports the rule shapes the module uses; the field may be `meta[key]`. */
    public function validates(&$data)
    {
        $this->errors = false;
        $errors = [];
        foreach ($this->rules as $field => $rules) {
            [$isSet, $value] = self::read((array) $data, (string) $field);
            foreach ($rules as $name => $rule) {
                if (!$isSet && !empty($rule['if_set'])) {
                    continue;
                }
                $spec     = is_array($rule['rule']) ? $rule['rule'] : [$rule['rule']];
                $callable = array_shift($spec);
                if (is_string($callable)) {
                    if (!method_exists($this, $callable)) {
                        throw new BadMethodCallException("Blesta's Input has no rule '{$callable}'");
                    }
                    $callable = [$this, $callable];
                }
                $passed = is_bool($callable) ? $callable : (bool) $callable($value, ...$spec);
                if (!empty($rule['negate'])) {
                    $passed = !$passed;
                }
                if (!$passed) {
                    $errors[$field][$name] = $rule['message'] ?? '';
                    if (!empty($rule['last'])) {
                        break;
                    }
                    if (!empty($rule['final'])) {
                        break 2;
                    }
                }
            }
        }
        $this->errors = $errors ?: false;
        return $errors === [];
    }

    /** @return array{bool, mixed} */
    private static function read(array $data, string $field): array
    {
        preg_match_all('/[^\[\]]+/', $field, $m);
        foreach ($m[0] as $part) {
            if (!is_array($data) || !array_key_exists($part, $data)) {
                return [false, null];
            }
            $data = $data[$part];
        }
        return [true, $data];
    }
}

#[AllowDynamicProperties]
final class View
{
    public $base_uri;
    private array $vars = [];
    private string $path = '';

    public function __construct(private $file = null, private $dir = null)
    {
    }

    public function setDefaultView($path)
    {
        $this->path = $path;
    }

    public function set($name, $value = null)
    {
        $this->vars[$name] = $value;
    }

    /** Templates call `$this->_('Key')` (echoes) and `$this->_('Key', true)` (returns). */
    public function _($key, $return = false, ...$args)
    {
        return Language::_($key, $return, ...$args);
    }

    public function fetch()
    {
        if (!is_string($this->path) || $this->path === '') {
            throw new RuntimeException('setDefaultView() was not called');
        }
        // The path is relative to Blesta's root, where the module under test would be.
        if ($this->path !== 'components' . DS . 'modules' . DS . 'paneldns' . DS) {
            throw new RuntimeException('Unexpected view path ' . $this->path);
        }
        $template = PANELDNS_MODULE_DIR . DS . 'views' . DS . $this->dir . DS . $this->file . '.pdt';
        $render   = function (string $__template, array $__vars) {
            extract($__vars);
            ob_start();
            try {
                include $__template;
            } catch (Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return ob_get_clean();
        };
        return $render->call($this, $template, $this->vars);
    }
}

/** minphp's Form echoes unless told to return, and adds `_csrf_token` to every form. */
final class Form
{
    private function out(string $html): void
    {
        echo $html . "\n";
    }

    private function attrs(array $attributes): string
    {
        $html = '';
        foreach ($attributes as $name => $value) {
            if (is_array($value)) {
                $value = implode(' ', $value);
            }
            $html .= ' ' . $name . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
        }
        return $html;
    }

    public function create($uri = null, $attributes = [])
    {
        $attributes = array_merge(['method' => 'post', 'action' => $uri ?? ($_SERVER['REQUEST_URI'] ?? '')], (array) $attributes);
        $this->out('<form' . $this->attrs($attributes) . '>');
        $this->fieldHidden('_csrf_token', 'blesta-token');
    }

    public function end($end_str = null)
    {
        $this->out('</form>' . $end_str);
    }

    public function label($name, $for = null, ?array $attributes = null, $preserve_tags = false)
    {
        $attributes = ($for === null ? [] : ['for' => $for]) + (array) $attributes;
        $this->out('<label' . $this->attrs($attributes) . '>'
            . ($preserve_tags ? $name : htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8')) . '</label>');
    }

    private function input(string $type, $name, $value, $attributes): void
    {
        $this->out('<input' . $this->attrs(array_merge(['type' => $type, 'name' => $name, 'value' => $value ?? ''], (array) $attributes)) . '>');
    }

    public function fieldText($name, $value = null, $attributes = [])
    {
        $this->input('text', $name, $value, $attributes);
    }

    public function fieldHidden($name, $value = null, $attributes = [])
    {
        $this->input('hidden', $name, $value, $attributes);
    }

    public function fieldPassword($name, $attributes = [])
    {
        $this->input('password', $name, '', $attributes);
    }

    public function fieldSubmit($name, $value = null, $attributes = [])
    {
        $this->input('submit', $name, $value, $attributes);
    }

    public function fieldCheckbox($name, $value = null, $checked = false, $attributes = [])
    {
        $this->input('checkbox', $name, $value, ($checked ? ['checked' => 'checked'] : []) + (array) $attributes);
    }

    public function fieldNumber($name, $value = null, $min = null, $max = null, $step = null, $attributes = [])
    {
        $this->input('number', $name, $value,
            array_filter(['min' => $min, 'max' => $max, 'step' => $step], static fn ($v) => $v !== null) + (array) $attributes);
    }

    public function fieldTextarea($name, $value = null, $attributes = [])
    {
        $this->out('<textarea' . $this->attrs(['name' => $name] + (array) $attributes) . '>'
            . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '</textarea>');
    }

    public function fieldSelect($name, $options = [], $selected_value = null, $attributes = [])
    {
        $this->out('<select' . $this->attrs(['name' => $name] + (array) $attributes) . '>');
        foreach ($options as $value => $label) {
            $this->out('<option' . $this->attrs(['value' => $value] + ((string) $value === (string) $selected_value ? ['selected' => 'selected'] : []))
                . '>' . htmlspecialchars((string) $label, ENT_QUOTES, 'UTF-8') . '</option>');
        }
        $this->out('</select>');
    }
}

final class Html
{
    public function safe($str)
    {
        return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
    }

    public function ifSet(&$str, $else = null)
    {
        return $str ?? $else;
    }
}

final class Widget
{
    public function clear()
    {
    }

    public function setLinkButtons(array $links)
    {
        foreach ($links as $link) {
            echo '<a href="' . htmlspecialchars($link['attributes']['href'], ENT_QUOTES, 'UTF-8') . '">' . $link['name'] . "</a>\n";
        }
    }

    public function setTabs(array $tabs)
    {
    }

    public function setBodyWrapper($wrap)
    {
    }

    public function create($title = null, ?array $attributes = null, $render = null)
    {
        echo '<section><h2>' . $title . "</h2>\n";
    }

    public function footer()
    {
    }

    public function end()
    {
        echo "</section>\n";
    }
}

#[AllowDynamicProperties]
abstract class Module
{
    public $base_uri = '/admin/';
    protected $config;
    protected $module;
    protected $module_row;

    /** @var array<int, array{url: string, data: mixed, direction: string, success: bool}> */
    public array $testLog = [];
    /** @var object[] */
    public array $testRows = [];
    private array $testMessages = [];

    public function install()
    {
    }

    public function upgrade($current_version)
    {
    }

    public function uninstall($module_id, $last_instance)
    {
    }

    public function cron($key)
    {
    }

    protected function loadConfig($file)
    {
        $this->config = json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
        // The getters run every one of these through Language::_().
        foreach (['name', 'description'] as $key) {
            Language::_($this->config->$key, true);
        }
    }

    public function getVersion()
    {
        return $this->config->version;
    }

    public function getName()
    {
        return Language::_($this->config->name, true);
    }

    public function getModule()
    {
        return $this->module;
    }

    public function setModule($module)
    {
        $this->module = $module;
    }

    public function setModuleRow($module_row)
    {
        $this->module_row = $module_row;
    }

    public function getModuleRow($module_row_id = null)
    {
        if ($module_row_id === null) {
            return $this->module_row;
        }
        foreach ($this->testRows as $row) {
            if ((int) $row->id === (int) $module_row_id) {
                return $row;
            }
        }
        return null;
    }

    public function getModuleRows($module_group_id = null)
    {
        return $this->testRows;
    }

    public function getEmailTags()
    {
        return $this->config->email_tags ?? [];
    }

    public function getEmailTemplate()
    {
        return Configure::get('Paneldns.email_templates');
    }

    public function getServiceName($service)
    {
        foreach ($service->fields as $field) {
            if ($field->key === ($this->config->service->name_key ?? null)) {
                return $field->value;
            }
        }
        return null;
    }

    public function errors()
    {
        return $this->Input->errors();
    }

    public function getMessages()
    {
        return $this->testMessages;
    }

    protected function setMessage($type, $message)
    {
        $this->testMessages[$type][] = $message;
    }

    /** Protected, as Blesta declares it: only the module itself may call it. */
    protected function log($url, $data = null, $direction = 'input', $success = false)
    {
        $this->testLog[] = ['url' => $url, 'data' => $data, 'direction' => $direction, 'success' => $success];
        return 'abcdef12';
    }

    protected function serviceFieldsToObject(array $fields)
    {
        $object = new stdClass();
        foreach ($fields as $field) {
            $object->{$field->key} = $field->value;
        }
        return $object;
    }

    public function manageModule($module, array &$vars)
    {
        return '';
    }

    public function manageAddRow(array &$vars)
    {
        return '';
    }

    public function manageEditRow($module_row, array &$vars)
    {
        return '';
    }

    public function addModuleRow(array &$vars)
    {
        return [];
    }

    public function editModuleRow($module_row, array &$vars)
    {
        return [];
    }

    public function deleteModuleRow($module_row)
    {
    }

    public function getPackageFields($vars = null)
    {
        return new Blesta\Core\Util\Input\Fields\InputFields();
    }

    public function addPackage(?array $vars = null)
    {
        $meta = [];
        foreach ($vars['meta'] ?? [] as $key => $value) {
            $meta[] = ['key' => $key, 'value' => $value, 'encrypted' => 0];
        }
        return $meta;
    }

    public function editPackage($package, ?array $vars = null)
    {
        return $this->addPackage($vars);
    }

    public function validateService($package, ?array $vars = null)
    {
        return true;
    }

    public function validateServiceEdit($service, ?array $vars = null)
    {
        return true;
    }

    public function addService($package, ?array $vars = null, $parent_package = null, $parent_service = null, $status = 'pending')
    {
        return [];
    }

    public function editService($package, $service, array $vars = [], $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function suspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function unsuspendService($package, $service, $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function cancelService($package, $service, $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function uncancelService($package, $service, array $vars = [], $parent_package = null, $parent_service = null)
    {
        return false;
    }

    public function changeServicePackage($package_from, $package_to, $service, $parent_package = null, $parent_service = null)
    {
        return null;
    }

    public function getAdminAddFields($package, $vars = null)
    {
        return new Blesta\Core\Util\Input\Fields\InputFields();
    }

    public function getClientAddFields($package, $vars = null)
    {
        return new Blesta\Core\Util\Input\Fields\InputFields();
    }

    public function getAdminEditFields($package, $vars = null)
    {
        return new Blesta\Core\Util\Input\Fields\InputFields();
    }

    public function getAdminServiceInfo($service, $package)
    {
        return '';
    }

    public function getClientServiceInfo($service, $package)
    {
        return '';
    }

    public function getAdminTabs($package)
    {
        return [];
    }

    public function getClientTabs($package)
    {
        return [];
    }
}

#[AllowDynamicProperties]
abstract class Plugin
{
    protected $config;
    /** @var string[] what was sent to Blesta's own log */
    public array $testErrors = [];

    protected function loadConfig($file)
    {
        $this->config = json_decode((string) file_get_contents($file), false, 512, JSON_THROW_ON_ERROR);
    }

    public function getName()
    {
        return Language::_($this->config->name, true);
    }

    public function getDescription()
    {
        return Language::_($this->config->description, true);
    }

    protected function getFromContainer($id)
    {
        return new class($this) {
            public function __construct(private object $plugin)
            {
            }

            public function error($message)
            {
                $this->plugin->testErrors[] = $message;
            }
        };
    }
}

}

namespace Blesta\Core\Util\Input\Fields {

/** Records the fields a form is built from. */
final class InputFields
{
    /** @var object[] */
    public array $fields = [];

    public function label($name, $for = null, ?array $attributes = null, $preserve_tags = false)
    {
        return new InputField('label', ['name' => $name, 'for' => $for]);
    }

    public function fieldText($name, $value = null, $attributes = [])
    {
        return new InputField('fieldText', ['name' => $name, 'value' => $value, 'attributes' => $attributes]);
    }

    public function fieldCheckbox($name, $value = null, $checked = false, $attributes = [])
    {
        return new InputField('fieldCheckbox', ['name' => $name, 'value' => $value, 'checked' => $checked, 'attributes' => $attributes]);
    }

    public function fieldTextarea($name, $value = null, $attributes = [])
    {
        return new InputField('fieldTextarea', ['name' => $name, 'value' => $value, 'attributes' => $attributes]);
    }

    public function tooltip($message)
    {
        return new InputField('tooltip', ['message' => $message]);
    }

    public function setField($field)
    {
        $this->fields[] = $field;
    }

    public function getFields()
    {
        return $this->fields;
    }
}

final class InputField
{
    /** @var InputField[] */
    public array $fields = [];

    public function __construct(public string $type, public array $params)
    {
    }

    public function attach($field)
    {
        $this->fields[] = $field;
    }
}

}

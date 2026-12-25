<?php
/**
 * A feature of the network, such as the forum: its settings, and access to its code.
 */
#[AllowDynamicProperties]
class W_BaseWidget {

    /** Name of the instance, as in /photo/index/index. */
    public $dir;
    /** Name of the directory in widgets that contains the code. Several instances can share it. */
    public $root;
    public $id;
    public $name;
    /** Settings that pages and scripts may know. */
    public $config = array();
    /** Settings that must not be shown to visitors. */
    public $privateConfig = array();

    /** The settings as they were loaded, to find out what has changed. */
    private $loaded = array();
    /** How many actions are being performed, one within the other. */
    private static $depth = 0;

    /** Loads a widget. @throws NF_Exception  if it does not exist */
    public static function factory($identifier) {
        $app = W_Cache::getClass('app');
        $xml = call_user_func(array($app, 'getWidgetPublicConfig'), $identifier);
        if (! $xml) { throw new NF_Exception("Cannot read the configuration of $identifier"); }
        $widget = new W_Widget();
        $widget->dir = basename(call_user_func(array($app, 'getInstanceDirectory'), $identifier));
        $widget->root = (string) $xml['root'];
        $widget->id = (string) $xml['id'];
        $widget->name = (string) $xml->name;
        if (! is_dir(W_WidgetApp::includePrefix() . '/widgets/' . $widget->root) || $widget->root === '') { throw new NF_Exception("The code of $widget->dir is missing"); }
        $widget->config = self::read($xml->config);
        $widget->privateConfig = self::read($xml->privateConfig);
        $private = call_user_func(array($app, 'getWidgetPrivateConfig'), $widget);
        if ($private) { $widget->privateConfig = self::read($private->privateConfig) + $widget->privateConfig; }
        $widget->loaded = array($widget->config, $widget->privateConfig);
        W_Cache::putWidget($widget);
        return $widget;
    }

    // Configuration --------------------------------------------------------------------------------

    private static function read($element): array {
        $values = array();
        foreach ($element ? $element->children() : array() as $name => $child) {
            $value = (string) $child;
            $values[$name] = (string) $child['type'] === 'number' && is_numeric($value) ? $value + 0 : $value;
        }
        return $values;
    }

    private static function write(array $values): string {
        $xml = '';
        foreach ($values as $name => $value) {
            if ($value === null || ! preg_match('/^[A-Za-z_][\w.-]*$/', $name)) { continue; }
            $type = is_int($value) || is_float($value) ? 'number' : 'string';
            if (is_bool($value)) { $value = $value ? '1' : ''; }
            $xml .= "\n<$name type=\"$type\">" . htmlspecialchars(Collective_Text::clean((string) $value), ENT_XML1 | ENT_QUOTES, 'UTF-8') . "</$name>";
        }
        return $xml . "\n";
    }

    /**
     * Saves the settings that this request has changed.
     *
     * Others may have been saved by another request in the meantime. Those are kept.
     */
    public function saveConfig() {
        $app = W_Cache::getClass('app');
        $lock = 'widget-' . $this->dir;
        Collective_Db::lock($lock, 10);
        try {
            Collective_Settings::forget();
            $xml = W_WidgetApp::configuration($this->dir, 'public');
            $public = $xml === null ? null : @simplexml_load_string($xml);
            $xml = W_WidgetApp::configuration($this->dir, 'private');
            $private = $xml === null ? null : @simplexml_load_string($xml);
            $stored = array($public ? self::read($public->config) : array(), $private ? self::read($private->privateConfig) : array());
            $this->config = self::merge($stored[0], $this->loaded[0], $this->config);
            $this->privateConfig = self::merge($stored[1], $this->loaded[1], $this->privateConfig);
            $this->loaded = array($this->config, $this->privateConfig);
            $start = '<?xml version="1.0"?>' . "\n";
            call_user_func(array($app, 'putWidgetPublicConfig'), $this, $start . '<widget id="' . htmlspecialchars($this->id) . '" root="' . htmlspecialchars($this->root) . '">'
                    . "\n<name>" . htmlspecialchars($this->name) . "</name>\n<config>" . self::write($this->config) . "</config>\n<privateConfig/>\n</widget>");
            call_user_func(array($app, 'putWidgetPrivateConfig'), $this, $start . "<privateConfigWrapper>\n<privateConfig>" . self::write($this->privateConfig) . "</privateConfig>\n</privateConfigWrapper>");
        } finally {
            Collective_Db::unlock($lock);
        }
    }

    /** Applies the differences between $old and $new to $stored. */
    private static function merge(array $stored, array $old, array $new): array {
        foreach ($new as $name => $value) {
            if (! array_key_exists($name, $old) || $old[$name] !== $value || ! array_key_exists($name, $stored)) { $stored[$name] = $value; }
        }
        foreach (array_diff_key($old, $new) as $name => $value) { unset($stored[$name]); }
        return $stored;
    }

    public function __get($name) {
        switch ($name) {
            case 'title': case 'displayName': case 'description': return $this->config[$name] ?? null;
        }
        return null;
    }

    public function __isset($name) {
        return $this->__get($name) !== null;
    }

    // Code -----------------------------------------------------------------------------------------

    /** Path of the directory with the code. */
    private function codePath(): string {
        return W_WidgetApp::includePrefix() . '/widgets/' . $this->root;
    }

    /** @internal  Includes the models and the files directly in lib. */
    public function loadCode($app) {
        foreach (array('lib', 'models') as $directory) {
            $path = $this->codePath() . '/' . $directory;
            foreach (call_user_func(array($app, 'findPhpInDirectory'), $path) as $file) { require_once "$path/$file"; }
        }
    }

    public function modelPath($model) {
        return $this->codePath() . "/models/$model.php";
    }

    /** Includes a file of this widget, e.g., /lib/helpers/Photo_PhotoHelper.php. */
    public function includeFileOnce($path) {
        return require_once $this->codePath() . $path;
    }

    /**
     * Finds a template. A file in instances/<widget>/templates takes the place of the one that comes with
     * the code, so that pages can be changed without the change being lost with the next version.
     *
     * @return string|null  the path, or null if it does not exist
     */
    public function templatePath($controller, $template) {
        $file = "/templates/$controller/$template.php";
        if (strpos($file, '..') !== false) { return null; }
        foreach (array(NF_APP_BASE . '/instances/' . $this->dir, $this->codePath()) as $directory) {
            if (is_file($directory . $file)) { return $directory . $file; }
        }
        return null;
    }

    // Plugins are pieces of HTML that the owner adds to certain places, e.g., "pageEnd".

    /** Returns the HTML that the owner has entered, or null. */
    public function getPlugin($name) {
        return Collective_Settings::get("plugin.$this->dir.$name");
    }

    /** Saves HTML for a certain place; empty text removes it. */
    public function setPlugin($name, $html) {
        Collective_Settings::set("plugin.$this->dir.$name", trim((string) $html) === '' ? null : (string) $html);
    }

    /**
     * Outputs what the owner has entered for a certain place.
     *
     * If they have put a file instances/<widget>/plugins/<name>.php on the server, that file is included instead.
     *
     * @return boolean  whether there is anything for that place
     */
    public function includePlugin($name, $arguments = array()) {
        $path = NF_APP_BASE . "/instances/$this->dir/plugins/" . basename($name) . '.php';
        if (is_file($path)) {
            extract($arguments, EXTR_SKIP);
            include $path;
            return true;
        }
        $html = $this->getPlugin($name);
        echo (string) $html;
        return $html !== null;
    }

    // Addresses ------------------------------------------------------------------------------------

    /** Returns the address of an action of this widget. @param array|string|null $query */
    public function buildUrl($controller, $action, $query = null) {
        return Collective_Request::origin() . $this->buildRelativeUrl($controller, $action, $query);
    }

    /** Like buildUrl(), without the host. */
    public function buildRelativeUrl($controller, $action, $query = null) {
        return call_user_func(array(W_Cache::getClass('app'), 'composeRequest'), $this, $controller, $action, $query);
    }

    /** Returns the path of a picture, script or style sheet of this widget. */
    public function buildResourceUrl($path) {
        return '/xn_resources/widgets/' . $this->root . '/' . ltrim($path, '/');
    }

    // Actions --------------------------------------------------------------------------------------

    /** Returns the names of the controllers as they appear in addresses. */
    public function getControllerNames() {
        return array_map(static fn ($path) => lcfirst(basename($path, 'Controller.php')), glob($this->codePath() . '/controllers/*Controller.php') ?: array());
    }

    /** Creates a controller, or returns null if there is none with this name. */
    private function controller($name) {
        if (! preg_match('/^\w+$/', (string) $name)) { return null; }
        $class = ucfirst($this->root) . '_' . ucfirst($name) . 'Controller';
        if (! class_exists($class, false)) {
            $path = $this->codePath() . '/controllers/' . ucfirst($name) . 'Controller.php';
            if (! is_file($path)) { return null; }
            // Controllers may include other files when they are loaded, and expect to be in their widget
            W_Cache::push($this);
            try { require_once $path; } finally { W_Cache::pop($this); }
            if (! class_exists($class, false)) { return null; }
        }
        return new $class($this);
    }

    public function controllerHasAction($controller, $action) {
        $object = $this->controller($controller);
        return $object !== null && $object->_hasAction($action);
    }

    /**
     * Performs an action and writes its output.
     *
     * A problem in the requested action ends the page. A problem in a part of the page, such as the
     * latest photos, is logged and the rest of the page is shown without that part.
     *
     * @param array $arguments  what to pass to the action
     * @return mixed  what the action returned
     */
    public function dispatch($controller, $action, $arguments = array()) {
        W_Cache::push($this);
        $isPart = self::$depth > 0;
        self::$depth++;
        $level = ob_get_level();
        try {
            $object = $this->controller($controller);
            if (! $object) { throw new NF_Exception("$this->dir has no controller $controller"); }
            return $object->_perform($action, array_values((array) $arguments));
        } catch (NF_Exception_Cache_Hit $e) {
            return null;
        } catch (Throwable $e) {
            if (! $isPart || $e instanceof Collective_Answer || defined('UNIT_TESTING')) { throw $e; }
            while (ob_get_level() > $level) { ob_end_clean(); }
            if (! $e instanceof NF_Exception) { Collective_Errors::log($e); }
            return null;
        } finally {
            self::$depth--;
            W_Cache::pop($this);
        }
    }

    /** Returns whether the running action is performed by another action, not by the browser's request. */
    public static function isPart() {
        return self::$depth > 1;
    }

    /** Performs an action. @return array  what the action returned, and its output */
    public function capture($controller, $action, $arguments = array()) {
        ob_start();
        try {
            $result = $this->dispatch($controller, $action, $arguments);
        } catch (Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return array($result, ob_get_clean());
    }
}

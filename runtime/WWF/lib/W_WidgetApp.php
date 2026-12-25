<?php
/**
 * The application as a whole: finds the widgets and their settings, and hands each request to the right one.
 *
 * A widget is a feature such as "photo". Its code is in widgets/photo; what the owner calls it and how it
 * is set up is its configuration. The configuration that comes with the code, in instances/photo and
 * xn_private, is only the starting point: changes are saved in the database, so that a new version of the
 * code can be uploaded without losing them.
 */
class W_WidgetApp {

    /** Starts answering the request. */
    public static function go() {
        static::loadWidgets();
        static::dispatchRequest();
    }

    // Files ----------------------------------------------------------------------------------------

    /** Directory that contains lib and widgets. */
    public static function includePrefix() {
        return defined('W_INCLUDE_PREFIX') ? W_INCLUDE_PREFIX : NF_APP_BASE;
    }

    /** Includes a file, given its path in the application, e.g., /lib/XG_App.php. */
    public static function includeFileOnce($path, $isRelative = true) {
        return require_once ($isRelative ? self::includePrefix() : '') . $path;
    }

    /** Returns the names of the PHP files in a directory. */
    public static function findPhpInDirectory($directory) {
        return array_map('basename', glob($directory . '/*.php') ?: array());
    }

    // Widget instances and their configuration -----------------------------------------------------

    /** Returns the widget instances to load: those that come with the code, and those that the owner has added. */
    public static function getInstances() {
        $paths = array();
        foreach (glob(NF_APP_BASE . '/instances/*', GLOB_ONLYDIR) ?: array() as $path) { $paths[basename($path)] = $path; }
        foreach (Collective_Settings::startingWith('widget.') as $name => $xml) {
            list($directory, $kind) = explode('.', $name . '.');
            if ($kind === 'public' && ! isset($paths[$directory])) { $paths[$directory] = NF_APP_BASE . '/instances/' . $directory; }
        }
        ksort($paths);
        return array_values($paths);
    }

    /** Returns what to pass to W_BaseWidget::factory(), given a directory name such as "photo". */
    public static function getInstanceIdentifier($directory) {
        return NF_APP_BASE . '/instances/' . $directory . '/';
    }

    public static function getInstanceDirectory($identifier) {
        return $identifier;
    }

    /** Returns the public configuration of a widget instance. @throws NF_Exception  if there is no such instance */
    public static function getWidgetPublicConfig($identifier) {
        $directory = basename($identifier);
        $xml = self::configuration($directory, 'public');
        $element = $xml === null ? false : @simplexml_load_string($xml);
        if (! $element) { throw new NF_Exception("There is no widget $directory"); }
        return $element;
    }

    /** Returns the private configuration of a widget instance, or false. */
    public static function getWidgetPrivateConfig(W_BaseWidget $widget) {
        $xml = self::configuration($widget->dir, 'private');
        return $xml === null ? false : @simplexml_load_string($xml);
    }

    /** Returns the XML of a configuration as it was last saved, or as it comes with the code, or null. */
    public static function configuration($directory, $kind) {
        if (! preg_match('/^\w+$/', $directory)) { return null; }
        $xml = Collective_Settings::get("widget.$directory.$kind");
        if ($xml !== null) { return $xml; }
        $path = $kind === 'public' ? "/instances/$directory/widget-configuration.xml" : "/xn_private/$directory-private-configuration.xml";
        return is_file(NF_APP_BASE . $path) ? file_get_contents(NF_APP_BASE . $path) : null;
    }

    public static function putWidgetPublicConfig(W_BaseWidget $widget, $xml) {
        Collective_Settings::set("widget.$widget->dir.public", $xml);
    }

    public static function putWidgetPrivateConfig(W_BaseWidget $widget, $xml) {
        Collective_Settings::set("widget.$widget->dir.private", $xml);
    }

    /** Adds a widget instance, e.g., another tab of pages. */
    public static function createInstance($directory, $publicXml, $privateXml) {
        if (! preg_match('/^\w+$/', $directory)) { throw new XN_IllegalArgumentException("$directory cannot be the name of a widget"); }
        Collective_Settings::set("widget.$directory.public", $publicXml);
        Collective_Settings::set("widget.$directory.private", $privateXml);
    }

    public static function deleteInstance($directory) {
        Collective_Settings::set("widget.$directory.public", null);
        Collective_Settings::set("widget.$directory.private", null);
        W_Cache::removeWidget($directory);
    }

    /** Loads the configuration of all widgets, their models, and the files in their lib directories. */
    public static function loadWidgets() {
        foreach (static::getInstances() as $path) {
            try {
                $widget = W_Widget::factory(static::getInstanceIdentifier(basename($path)));
            } catch (NF_Exception $e) {
                continue;
            }
            foreach (static::findPhpInDirectory(self::includePrefix() . "/widgets/$widget->root/models") as $file) { W_Cache::putModel(basename($file, '.php'), $widget); }
        }
        foreach (W_Cache::allWidgets() as $widget) { $widget->loadCode(static::class); }
    }

    // Addresses ------------------------------------------------------------------------------------

    /**
     * Returns the path of an action, e.g., /photo/photo/show?id=5.
     *
     * @param W_BaseWidget $widget
     * @param array|string|null $query  parameters, or text that begins with ?, # or /
     */
    public static function composeRequest($widget, $controller, $action, $query = null) {
        if (is_array($query)) { $query = http_build_query($query, '', '&'); }
        $query = (string) $query;
        if ($query !== '' && strpos('?#/', $query[0]) === false) { $query = '?' . $query; }
        return '/' . (is_object($widget) ? $widget->dir : $widget) . '/' . $controller . '/' . $action . $query;
    }

    /** Returns the widget, controller and action for the address that was requested. */
    public static function routeRequest() {
        return self::parsePath($_SERVER['PATH_INFO'] ?? '/');
    }

    /**
     * Splits a path into widgetName, controllerName and actionName.
     *
     * Paths of members and groups are short: /profile/jo is the page of Jo, /group/cooks/forum/topic/show
     * is a topic of the group Cooks. The name goes into $_GET.
     */
    public static function parsePath($path) {
        $parts = array_values(array_filter(explode('/', (string) $path), static fn ($part) => $part !== ''));
        $names = Collective_Routes::parse($parts);
        if ($names) { return $names; }
        $names = array('widgetName' => $parts[0] ?? 'main', 'controllerName' => $parts[1] ?? 'index', 'actionName' => $parts[2] ?? 'index');
        if ($names['widgetName'] === 'profile' && isset($parts[1])) {
            $_GET['id'] = $_REQUEST['id'] = $parts[1];
            return array('widgetName' => 'profiles', 'controllerName' => 'profile', 'actionName' => 'show');
        }
        if ($names['widgetName'] === 'group' && isset($parts[1])) {
            $_GET['groupUrl'] = $_REQUEST['groupUrl'] = $parts[1];
            $parts = array_slice($parts, 2);
            $names = $parts ? Collective_Routes::parse($parts) : null;
            if ($names) { return $names; }
            switch (count($parts)) {
                case 0: return array('widgetName' => 'groups', 'controllerName' => 'group', 'actionName' => 'show');
                case 1:
                    // /group/cooks/forum is the forum of the group, /group/cooks/edit an action of the group itself
                    if ($parts[0] !== 'groups' && W_Cache::hasWidget($parts[0])) { return array('widgetName' => $parts[0], 'controllerName' => 'index', 'actionName' => 'index'); }
                    return array('widgetName' => 'groups', 'controllerName' => 'group', 'actionName' => $parts[0]);
                case 2: return array('widgetName' => 'groups', 'controllerName' => $parts[0], 'actionName' => $parts[1]);
            }
            return array('widgetName' => $parts[0], 'controllerName' => $parts[1], 'actionName' => $parts[2]);
        }
        if ($names['widgetName'] === 'xn' && $names['controllerName'] === 'detail' && isset($parts[2])) {
            $_GET['id'] = $_REQUEST['id'] = $parts[2];
            return array('widgetName' => 'main', 'controllerName' => 'index', 'actionName' => 'detail');
        }
        return $names;
    }

    /** Performs the action that was requested, or the given one. */
    public static function dispatchRequest($route = null) {
        $route = $route ?: static::routeRequest();
        W_Cache::getWidget($route['widgetName'])->dispatch($route['controllerName'], $route['actionName']);
    }
}

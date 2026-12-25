<?php
/**
 * Performs actions: action_show() works out what to show, then templates/<controller>/show.php shows it.
 *
 * The template can use the variables that the action has set on $this.
 */
#[AllowDynamicProperties]
abstract class NF_Controller {

    /** Key in the behaviours of _doRender(): array(cache key, labels) for storing the output. */
    const CACHE_AT_LOCATION = 'cacheAtLocation';

    /** What to do when the action has finished: name of a method and its arguments. @var array|null */
    protected $_disposition = null;

    private static $showsBoundaries = false;

    // Performing -----------------------------------------------------------------------------------

    /** @internal  Performs an action and shows its result. */
    public function _perform($action, array $arguments = array()) {
        if (! $this->_hasAction($action)) { throw new NF_Exception(get_class($this) . " has no action $action"); }
        $this->_before();
        if ($this->_disposition === null) { // _before() may have decided already, e.g., to redirect
            $result = $this->_invokeAction($action, $arguments);
        } else {
            $result = null;
        }
        $this->_after();
        $this->_dispose();
        return $result;
    }

    /** Shows what the action has decided to show. */
    private function _dispose() {
        while ($this->_disposition) {
            $disposition = $this->_disposition;
            $this->_disposition = null;
            $method = array_shift($disposition);
            call_user_func_array(array($this, $method), $disposition);
        }
    }

    /** Code to run before every action. */
    protected function _before() { }

    /** Code to run after every action, before the output. */
    protected function _after() { }

    /** Returns the function for an action. */
    public function _buildActionCallback($action) {
        return array($this, 'action_' . $action);
    }

    public function _hasAction($action) {
        return is_callable($this->_buildActionCallback($action)) && method_exists($this, 'action_' . $action);
    }

    /** Calls the function for an action. If it does not say otherwise, the template of the same name is shown afterwards. */
    protected function _invokeAction($action, $args = null) {
        $callback = $this->_buildActionCallback($action);
        $method = new ReflectionMethod($callback[0], $callback[1]);
        $arguments = array_values((array) $args);
        if ($method->getNumberOfRequiredParameters() > count($arguments)) { throw new NF_Exception("The action $action cannot be requested directly"); }
        $this->_disposition = array('_doRender', substr($callback[1], strlen('action_')), $this->_controllerToUrl($method->getDeclaringClass()->getName()), null, null, true);
        return call_user_func_array($callback, $arguments);
    }

    // What an action can decide --------------------------------------------------------------------

    /** Shows another template. */
    protected function render($template = null, $controller = null) {
        if ($template === null || $controller === null) {
            $caller = debug_backtrace(0, 2)[1];
            if ($template === null) { $template = substr($caller['function'], strlen('action_')); }
            if ($controller === null) { $controller = $this->_controllerToUrl($caller['class']); }
        }
        $this->_disposition = array('_doRender', $template, $controller, $this->_disposition[3] ?? null);
    }

    /** Shows nothing, because the action has written its output itself. */
    protected function renderNothing() {
        $this->_disposition = array();
    }

    /** Performs another action instead, without the browser noticing. */
    protected function forwardTo($action, $controller = null, $args = null) {
        $this->_disposition = array();
        $controller = $controller ?: $this->_controllerToUrl(get_class($this));
        $this->_forward($action, $controller, (array) $args);
    }

    abstract protected function _forward($action, $controller, array $args);

    /** Sends the browser to another action, or to an address. */
    protected function redirectTo($action, $controller = null, $query_string = null) {
        $isAddress = strpos((string) $action, '/') !== false || strpos((string) $action, ':') !== false;
        $url = $isAddress ? $action : $this->_buildUrl($controller ?: $this->_controllerToUrl(get_class($this)), $action, $query_string);
        $this->_disposition = array('_sendRedirect', $url);
    }

    /** The action may do more after redirectTo(), so the browser is told only when the action has finished. */
    protected function _sendRedirect($url) {
        // Search engines should learn at once that a page does not exist, not from another page
        if (preg_match('@/error/404$@', $url)) { XG_App::showNotFound(); exit; }
        header('Location: ' . str_replace(array("\r", "\n"), '', $url));
        // Anything the page would still write is of no use to the browser
        if (PHP_SAPI !== 'cli') { exit; }
    }

    /**
     * Takes the output from the cache if possible, and otherwise puts it there.
     *
     * @param string|array $labels  identify the output. Passing one of them to invalidateCache() removes it
     * @param int|null $maxAge  for how many seconds it may be used
     */
    protected function setCaching($labels = null, $maxAge = null) {
        if (isset($_GET['xn_debug']) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { return; }
        $caller = debug_backtrace(0, 2)[1];
        $labels = (array) $labels;
        $key = $this->_cacheKey($caller['class'], $caller['function'], $labels);
        $output = XN_Cache::get($key, $maxAge);
        if ($output !== null) { $this->_showCached($output); }
        array_push($labels, NF::INVALIDATE_ALL, NF::CONTENT_CHANGED);
        $this->_disposition = array('_doRender', substr($caller['function'], strlen('action_')), $this->_controllerToUrl($caller['class']), array(self::CACHE_AT_LOCATION => array($key, $labels)));
    }

    /** Returns the name of the output of an action in the cache. It looks different in another language, on a phone, or as JSON. */
    protected function _cacheKey($class, $function, array $labels) {
        return implode(' ', array('output', $class, $function, implode(' ', $labels), self::_getRenderingStrategy(), defined('XG_LOCALE') ? XG_LOCALE : '', class_exists('XG_Browser', false) ? get_class(XG_Browser::current()) : '', Collective_Request::origin()));
    }

    /** Shows cached output, and ends the action. */
    protected function _showCached(array $output) {
        if ($output['type'] !== '' && ! headers_sent()) { header($output['type']); }
        if ($output['isJson']) { Collective_Output::answer($output['text']); }
        echo $output['text'];
        foreach ($output['effects'] as list($callback, $arguments)) { call_user_func_array($callback, $arguments); }
        throw new NF_Exception_Cache_Hit();
    }

    /** Removes output that was cached with any of the labels. */
    public static function invalidateCache($labels) {
        XN_Cache::invalidate($labels);
    }

    // Showing --------------------------------------------------------------------------------------

    /** Returns how to present the result: html, json, or htmljson (an object with the page as its "html"). */
    protected static function _getRenderingStrategy() {
        $strategy = $_GET['xn_out'] ?? '';
        return in_array($strategy, array('json', 'htmljson'), true) ? $strategy : 'html';
    }

    /** @param bool $isImplied  whether the action has not said what to show. If there is no template of its name then, there is nothing to show */
    protected function _doRender($template, $controller, $behaviors = null, $args = null, $isImplied = false) {
        if (PHP_SAPI !== 'cli' && preg_grep('/^Location:/i', headers_list())) { exit; } // the action has sent the browser elsewhere by itself
        $strategy = self::_getRenderingStrategy();
        if ($isImplied && $this->_templatePath($controller, $template) === null) {
            // Actions that other actions perform return their result
            if ($strategy === 'html' || W_BaseWidget::isPart()) { return null; }
            $strategy = 'json';
        }
        $isCached = isset($behaviors[self::CACHE_AT_LOCATION]);
        $level = ob_get_level();
        ob_start();
        try {
            if ($isCached) { Collective_Output::startRecording(); }
            $result = call_user_func(array($this, '_doRender_' . $strategy), $template, $controller, $behaviors, $args);
        } catch (Throwable $e) {
            while (ob_get_level() > $level) { ob_end_clean(); }
            if ($isCached) { Collective_Output::stopRecording(); }
            return $this->error($e);
        }
        $text = ob_get_clean();
        if ($isCached) {
            $type = '';
            foreach (headers_list() as $header) { if (stripos($header, 'Content-Type:') === 0) { $type = $header; } }
            list($key, $labels) = $behaviors[self::CACHE_AT_LOCATION];
            XN_Cache::put($key, array('time' => time(), 'text' => $text, 'type' => $type, 'effects' => Collective_Output::stopRecording(), 'isJson' => $strategy !== 'html'), $labels);
        }
        if ($strategy !== 'html') { Collective_Output::answer($text); }
        echo $text;
        return $result;
    }

    /** Includes the template. Its variables are those of the controller ($this->x) and the arguments ($x). */
    protected function _doRender_html($template, $controller, $behaviors = null, $args = null) {
        $__path = $this->_templatePath($controller, $template);
        if ($__path === null) { throw new NF_Exception("The template $controller/$template does not exist"); }
        if (self::$showsBoundaries) { echo "\n<!-- $controller/$template -->\n"; }
        unset($template, $controller, $behaviors);
        if ($args) { extract((array) $args, EXTR_SKIP); }
        return include $__path;
    }

    protected function _doRender_json($template, $controller, $behaviors = null, $args = null) {
        $this->_sendJson($this->_publicVariables());
    }

    protected function _doRender_htmljson($template, $controller, $behaviors = null, $args = null) {
        ob_start();
        $this->_doRender_html($template, $controller, $behaviors, $args);
        $this->_sendJson(array('html' => trim(ob_get_clean())) + $this->_publicVariables());
    }

    private function _sendJson(array $values) {
        // Browsers must not take it for a page: it can contain what members have written
        if (! headers_sent()) { header('Content-Type: text/plain; charset=utf-8'); header('X-Content-Type-Options: nosniff'); }
        $json = new NF_JSON();
        echo $json->encode($values ?: new stdClass());
    }

    /** Returns the variables that the action has set. Names that start with an underscore are internal. */
    private function _publicVariables() {
        return array_filter(xg_public_variables($this), static fn ($name) => $name[0] !== '_', ARRAY_FILTER_USE_KEY);
    }

    abstract protected function _templatePath($controller, $template);

    /** Shows a template within a template. @param array|null $args  become local variables of the template */
    protected function renderPartial($template, $controller = null, $args = null) {
        if (is_array($controller)) { $args = $controller; $controller = null; }
        if ($controller === null) { $controller = $this->_controllerOfCaller(); }
        ob_start();
        $level = ob_get_level();
        try {
            $result = $this->_doRender_html($template, $controller, null, $args);
        } catch (Throwable $e) {
            while (ob_get_level() >= $level) { ob_end_clean(); }
            throw $e;
        }
        ob_end_flush();
        return $result === 1 ? null : $result; // 1 means that the template returned nothing. Some callers print the result
    }

    /** Returns the controller to whose templates the file that called renderPartial() belongs. */
    private function _controllerOfCaller() {
        foreach (debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 6) as $frame) {
            if (isset($frame['file']) && preg_match('@/templates/([^/]+)/[^/]+\.php$@', str_replace('\\', '/', $frame['file']), $match)) { return $match[1]; }
        }
        return $this->_controllerToUrl(get_class($this));
    }

    /** Deals with a problem in a template. */
    protected function error($e) {
        throw $e;
    }

    // Names ----------------------------------------------------------------------------------------

    abstract protected function _buildUrl($controller, $action, $qs = null);

    /** Returns the name of a controller as it appears in addresses: photo for Photo_PhotoController. */
    protected function _controllerToUrl($class) {
        return lcfirst(preg_replace('/^[^_]*_|Controller$/', '', $class));
    }

    /** Whether to write comments around the output of templates, for development. */
    public static function hideBoundaryComments() { self::$showsBoundaries = false; }

    public static function showBoundaryComments() { self::$showsBoundaries = true; }
}

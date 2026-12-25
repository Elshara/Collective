<?php
XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');

class Index_ErrorController extends XG_BrowserAwareController {

    protected $setResponseCodeInBefore;

    protected static $descriptions = array(
        403 => 'Forbidden',
        404 => 'Not Found',
    );

    public function _before() {
        $route = XG_App::getRequestedRoute();
        $this->setResponseCodeInBefore = false;
        if ($route['actionName']) {
            $code = intval($route['actionName']);
            if ($code) {
                if (!$this->_hasAction($code)) {
                    $this->redirectTo('error', 'index');
                    return;
                }
                $header = "HTTP/1.0 $code";
                if (isset(self::$descriptions[$code])) {
                    $header .= ' ' . self::$descriptions[$code];
                }
                header($header);
                $this->setResponseCodeInBefore = true;
            }
        }
    }

    public function action_301() {
        header("Location: " . xg_origin() . "/", true, 301);
        exit();
    }

    public function action_403() {
        header("Location: " . xg_origin() . "/", true, 301); // Should this be 403? [Jon Aquino 2008-04-29]
        exit();
    }

    /**
     * Tells people why the button that they pressed had no effect. Shown by XG_ActionHelper.
     *
     * @param $message string  the reason
     * @param $url string  the page to go back to
     */
    public function action_message($message = null, $url = '/') {
        if ($message === null) { return $this->redirectTo('/'); }
        http_response_code(422);
        $this->message = $message;
        $this->url = $url;
    }

    /**
     * Asks a question before the action of a button is performed. Shown by XG_ActionHelper to browsers without
     * scripts; the others ask it themselves.
     *
     * @param $question string  the question
     * @param $cancelUrl string  the page to go back to
     */
    public function action_question($question = null, $cancelUrl = '/') {
        if ($question === null) { return $this->redirectTo('/'); }
        $this->question = $question;
        $this->cancelUrl = $cancelUrl;
        $this->url = $_SERVER['REQUEST_URI'];
    }

    /**
     * Continues an action that takes longer than a program may run. Shown by XG_ActionHelper.
     *
     * @param $counter integer  how often the action has been performed
     */
    public function action_progress($counter = null) {
        if ($counter === null) { return $this->redirectTo('/'); }
        $this->counter = $counter;
        $this->url = $_SERVER['REQUEST_URI'];
    }

    public function action_404() {
        if (! $this->setResponseCodeInBefore) {
            header("HTTP/1.0 404 Not Found");
        }
        $this->links = array(xg_html('MAIN_PAGE') => '/');
        $this->links[xg_html('MEMBERS')] = W_Cache::getWidget('profiles')->buildUrl('members', '');
        $_enabledModules = XG_ModuleHelper::getEnabledModules();
        foreach ($_enabledModules as $name => $module) {
            if (isset($module->config['isFirstOrderFeature']) && $module->config['isFirstOrderFeature']) {
                if ('profiles' !== $module->dir && 'music' !== $module->dir  && 'activity' !== $module->dir && 'opensocial' !== $module->dir) {
                    $this->links[$module->title] = $module->buildUrl('index', 'index');
                }
            }
        }
    }


}

<?php
/** A controller of a widget. */
abstract class W_Controller extends NF_Controller {

    /** @var W_BaseWidget */
    protected $_widget;
    /** @var XN_Profile  whoever is looking at the page */
    protected $_user;

    public function __construct(W_BaseWidget $widget) {
        $this->_widget = $widget;
        $this->_user = XN_Profile::current();
    }

    /** Returns the address of an action of this widget. */
    protected function _buildUrl($controller, $action, $qs = null) {
        return $this->_widget->buildUrl($controller, $action, $qs);
    }

    protected function _templatePath($controller, $template) {
        return $this->_widget->templatePath($controller, $template);
    }

    protected function _forward($action, $controller, array $args) {
        if ($controller !== $this->_controllerToUrl(get_class($this))) {
            $this->_widget->dispatch($controller, $action, $args);
            return;
        }
        // Keep what this action has set: the other one uses it, e.g., the messages for a form
        if (! $this->_hasAction($action)) { throw new NF_Exception(get_class($this) . " has no action $action"); }
        $this->_invokeAction($action, $args);
    }
}

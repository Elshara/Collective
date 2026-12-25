<?php

/**
 * Tools for administrators.
 */
class Admin_IndexController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotAdmin();
    }

    /**
     * Leads to the page about the state of the installation.
     */
    public function action_index() {
        $this->redirectTo(W_Cache::getWidget('main')->buildUrl('site', 'system'));
    }

    /**
     * Shows the emails that the network sends, and sends an example to the current user.
     *
     * Expected GET or POST variables:
     *     type - name of the email: see Admin_MessageHelper::getAllTypes()
     *     custom_msg - whether to show a message that the sender has written
     *     sparse - whether to pretend that the network is new and has no content yet
     */
    public function action_testMessages() {
        $this->_widget->includeFileOnce('/lib/helpers/Admin_MessageHelper.php');
        $this->types = Admin_MessageHelper::getAllTypes();
        $values = $_SERVER['REQUEST_METHOD'] == 'POST' ? $_POST : ($_GET['type'] ? $_GET : array('type' => $this->types[0], 'custom_msg' => '1'));
        if (! in_array($values['type'], $this->types, true)) { $values['type'] = $this->types[0]; }
        $options = array('custom_msg' => (bool) $values['custom_msg'], 'sparse' => $values['sparse'] ? true : null);
        $this->form = new XNC_Form($values);
        $this->sentTo = null;
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            Admin_MessageHelper::sendMessage($values['type'], $options);
            $this->sentTo = $this->_user->email;
        }
        $this->message = Admin_MessageHelper::render($values['type'], $options);
    }

}

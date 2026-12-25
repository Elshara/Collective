<?php

/**
 * The owner's page about who may see the network, who may join it, and what members may do.
 */
class Index_PrivacyController extends W_Controller {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotOwner();
    }

    /** Shows the settings, or saves them. */
    public function action_edit() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            Index_PrivacyHelper::save($_POST);
            return $this->redirectTo('edit', 'privacy', array('saved' => 1));
        }
        $this->access = Index_PrivacyHelper::access();
        $this->switches = Index_PrivacyHelper::switches();
        $this->invitationUrl = Index_InvitationHelper::getBulkInvitationUrl();
    }

    /** Replaces the link with which any number of people can join. The old link stops working. */
    public function action_generateBulkInvitationUrl() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        Index_InvitationHelper::generateBulkInvitationUrl();
        $this->redirectTo('edit');
    }
}

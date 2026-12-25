<?php

/**
 * Dispatches requests pertaining to invitations.
 */
class Groups_InvitationController extends XG_GroupEnabledController {

    /**
     * Runs code before each action.
     */
    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationFormHelper.php');
        XG_HttpHelper::trimGetAndPostValues();
    }

    /**
     * Displays a form for sending invitations.
     *
     * Expected GET variables:
     *     sent - whether invitations were just sent
     *     noAddressesFound - whether the address import found 0 addresses
     *     creatingGroup - whether the group has just been created
     *
     * @param $formToOpen string  (optional) which form to open: enterEmailAddresses, inviteFriends, or emailApplication
     * @param $errors array  (optional) HTML error messages, optionally with keys field name
     */
    public function action_new($formToOpen = null, $errors = array()) {
        XG_SecurityHelper::redirectIfNotMember();
        $this->group = XG_GroupHelper::currentGroup();
        if (! Groups_SecurityHelper::currentUserCanSendInvites($this->group)) { return $this->redirectTo(xg_absolute_url('/')); }
        $this->showInvitationsSentMessage = $_GET['sent'];
        $this->showNoAddressesFoundMessage = $_GET['noAddressesFound'];
        $this->creatingGroup = $_GET['creatingGroup'];
        $this->invitationArgs = array(
                'formToOpen' => $formToOpen,
                'errors' => $errors,
                'createUrl' => $this->_buildUrl('invitation', 'create', array('groupId' => $this->group->id, 'creatingGroup' => $this->creatingGroup)),
                'submitText' => xg_text('SEND_INVITATIONS'),
                'friendsTitle' => xg_text('INVITE_FRIENDS'),
                'friendsText' => xg_text('INVITE_YOUR_FRIENDS_TO_GROUPNAME', $this->group->title),
                'unavailableFriends' => Groups_InvitationHelper::friendsInGroup($this->group));
    }

    /**
     * Processes the form for sending invitations.
     *
     * Expected GET variables:
     *     creatingGroup - whether the group has just been created
     *
     * Expected POST variables:
     *
     *     form - "enterEmailAddresses"
     *     emailAddresses - email addresses separated by commas, semicolons, and whitespace
     *     message - optional message for the invitation
     *
     * or
     *
     *     form - "inviteFriends"
     *     friends[], friendSet - see XG_FriendPickerHelper::chosen()
     *     inviteFriendsMessage - optional message for the invitation
     *
     * or
     *
     *     form - "emailApplication"
     *     file - a file containing CSV or VCF data
     */
    public function action_create() {
        XG_SecurityHelper::redirectIfNotMember();
        $group = XG_GroupHelper::currentGroup();
        if (! Groups_SecurityHelper::currentUserCanSendInvites($group)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation', array('groupId' => $group->id)); }
        $result = Index_InvitationFormHelper::process(array('inviteOrShare' => 'invite', 'groupId' => $group->id), Groups_InvitationHelper::friendsInGroup($group));
        if (isset($result['errorHtml'])) { return $this->forwardTo('new', 'invitation', array($_POST['form'], array($result['errorHtml']))); }
        if (isset($result['target'])) { return $this->redirectTo($_GET['creatingGroup'] ? XG_HttpHelper::addParameter($result['target'], 'creatingGroup', 1) : $result['target']); }
        $this->redirectToNext($group);
    }

    /** Goes to the group if it has just been made, and otherwise back to the form. */
    private function redirectToNext($group) {
        if ($_GET['creatingGroup']) {
            $this->redirectTo('show', 'group', array('id' => $group->id));
        } else {
            $this->redirectTo('new', 'invitation', array('sent' => 1, 'groupId' => $group->id));
        }
    }

    /**
     * Displays an AJAX-based form for editing the list of recipients for the invitation.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     creatingGroup - whether the group has just been created
     */
    public function action_editContactList($errorHtml = null) {
        XG_SecurityHelper::redirectIfNotMember();
        $group = XG_GroupHelper::currentGroup();
        if (! Groups_SecurityHelper::currentUserCanSendInvites($group)) { return $this->redirectTo(xg_absolute_url('/')); }
        if (! Index_InvitationFormHelper::contacts()) { return $this->redirectTo('new', 'invitation', array('noAddressesFound' => 1, 'groupId' => $group->id, 'creatingGroup' => $_GET['creatingGroup'])); }
        $this->invitationArgs = array(
                'errorHtml' => $errorHtml,
                'createUrl' => $this->_buildUrl('invitation', 'createWithContactList', array('contactListId' => $_GET['contactListId'], 'groupId' => $group->id, 'creatingGroup' => $_GET['creatingGroup'])),
                'cancelUrl' => $this->_buildUrl('invitation', 'new', array('groupId' => $group->id)),
                'submitText' => xg_text('INVITE'));
    }

    /**
     * Processes the Contact List form.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     creatingGroup - whether the group has just been created
     *
     * Expected POST variables:
     *     contacts[] - see XG_FriendPickerHelper::chosenContacts()
     *     message - optional message for the invitation
     */
    public function action_createWithContactList() {
        XG_SecurityHelper::redirectIfNotMember();
        $group = XG_GroupHelper::currentGroup();
        if (! Groups_SecurityHelper::currentUserCanSendInvites($group)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation', array('groupId' => $group->id)); }
        $result = Index_InvitationFormHelper::processContactListForm(array('inviteOrShare' => 'invite', 'groupId' => $group->id));
        if (isset($result['errorHtml'])) { return $this->forwardTo('editContactList', 'invitation', array($result['errorHtml'])); }
        $this->redirectToNext($group);
    }


    /**
     * Declines the invitation to the specified group.
     *
     * Expected GET variables:
     *     groupId - content ID for the group
     *     xn_out - set to "json" if this is an Ajax call
     *
     * @see Groups_GroupController::action_leave
     */
    public function action_delete() {
        $this->_widget->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
        XG_App::includeFileOnce('/lib/XG_SecurityHelper.php');
        if (! $this->_user->isLoggedIn()) { xg_echo_and_throw('Not signed in (878075988)'); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { xg_echo_and_throw('Not a POST (1129774302)'); }
        $group = XG_GroupHelper::currentGroup();
        if (! Groups_SecurityHelper::currentUserCanJoin($group)) { xg_echo_and_throw('Not allowed (1956493161)'); }
        if (! Group::userIsInvited($group)) { xg_echo_and_throw('Not invited (1410696845)'); }
        Group::setStatus($group, $this->_user->screenName, 'nonmember');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        Groups_InvitationHelper::setGroupInvitationStatus($group, $this->_user->email, 'declined');
        if ($_GET['xn_out'] != 'json') {
            $this->redirectTo('show', 'group', array('id' => $group->id));
            return;
        }
    }

}

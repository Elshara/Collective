<?php

/**
 * Dispatches requests pertaining to invitations.
 */
class Index_InvitationController extends W_Controller {

    /** Whether the script is deliberately exiting with a 500 HTTP status code */
    private $exitingWith500 = false;

    /**
     * Runs code before each action.
     */
    protected function _before() {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationFormHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationMode.php');
        XG_HttpHelper::trimGetAndPostValues();
    }

    /**
     * Displays a form for sending invitations.
     *
     * Expected GET variables:
     *     sent - whether invitations were just sent
     *     noAddressesFound - whether the address import found 0 addresses
     *
     * @param $formToOpen string  (optional) which form to open: enterEmailAddresses, inviteFriends, or emailApplication
     * @param $errors array  (optional) HTML error messages, optionally with keys field name
     */
    public function action_new($formToOpen = null, $errors = array()) {
        XG_SecurityHelper::redirectIfNotMember();
        if (! XG_App::canSendInvites($this->_user)) { return $this->redirectTo(xg_absolute_url('/')); }
        $this->showInvitationsSentMessage = $_GET['sent'];
        $this->showNoAddressesFoundMessage = $_GET['noAddressesFound'];
        // Friends are members already
        $this->invitationArgs = array(
                'formToOpen' => $formToOpen,
                'errors' => $errors,
                'createUrl' => $this->_buildUrl('invitation', 'create'),
                'submitText' => xg_text('SEND_INVITATIONS'));
        $this->canShareAddress = XG_App::allowJoinByAll();
    }

    /**
     * Processes the form for sending invitations.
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
        if (! XG_App::canSendInvites($this->_user)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation'); }
        $result = Index_InvitationFormHelper::process(array('inviteOrShare' => 'invite'));
        if (isset($result['errorHtml'])) { return $this->forwardTo('new', 'invitation', array($_POST['form'], array($result['errorHtml']))); }
        isset($result['target']) ? $this->redirectTo($result['target']) : $this->redirectTo('new', 'invitation', array('sent' => 1));
    }

    /**
     * Displays an AJAX-based form for editing the list of recipients for the invitation.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     */
    public function action_editContactList($errorHtml = null) {
        XG_SecurityHelper::redirectIfNotMember();
        if (! XG_App::canSendInvites($this->_user)) { return $this->redirectTo(xg_absolute_url('/')); }
        if (! Index_InvitationFormHelper::contacts()) { return $this->redirectTo('new', 'invitation', array('noAddressesFound' => 1)); }
        $this->invitationArgs = array(
                'errorHtml' => $errorHtml,
                'createUrl' => $this->_buildUrl('invitation', 'createWithContactList', array('contactListId' => $_GET['contactListId'])),
                'cancelUrl' => $this->_buildUrl('invitation', 'new'),
                'submitText' => xg_text('INVITE'));
    }

    /**
     * Processes the Contact List form.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *
     * Expected POST variables:
     *     contacts[] - see XG_FriendPickerHelper::chosenContacts()
     *     message - optional message for the invitation
     */
    public function action_createWithContactList() {
        XG_SecurityHelper::redirectIfNotMember();
        if (! XG_App::canSendInvites($this->_user)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation'); }
        $result = Index_InvitationFormHelper::processContactListForm(array('inviteOrShare' => 'invite'));
        if (isset($result['errorHtml'])) { return $this->forwardTo('editContactList', 'invitation', array($result['errorHtml'])); }
        $this->redirectTo('new', 'invitation', array('sent' => 1));
    }


    //#############################################################################
    // Common code. The actions below are shared between /main/invitation,
    // /groups/invitation, /events/invitation, and /main/sharing.
    //#############################################################################

    /**
     * Displays the different ways to invite or share.
     *
     * @param $args array:
     *     formToOpen - the form to open: enterEmailAddresses, inviteFriends, or emailApplication
     *     errors - HTML error messages of that form, optionally keyed by field name
     *     createUrl - the endpoint that calls Index_InvitationFormHelper::process()
     *     submitText - text for the submit buttons
     *     unavailableFriends - friends who cannot be chosen: screen name => reason; without it there is no list of friends
     *     friendsTitle, friendsText - texts for the list of friends
     */
    public function action_chooseInvitationMethod($args) {
        foreach ($args as $key => $value) { $this->{$key} = $value; }
        $this->friendsHtml = isset($args['unavailableFriends']) ? XG_FriendPickerHelper::html($args['unavailableFriends']) : '';
        if (! $this->formToOpen) { $this->formToOpen = $this->friendsHtml === '' || $_GET['emailAddresses'] ? 'enterEmailAddresses' : 'inviteFriends'; }
        $this->errorHtml = $args['errors'] ? '<div class="errordesc" role="alert">' . reset($args['errors']) . '</div>' : '';
        $this->form = new XNC_Form(array('emailAddresses' => $_REQUEST['emailAddresses'], 'message' => $_POST['message'], 'inviteFriendsMessage' => $_POST['inviteFriendsMessage']));
    }

    /**
     * Displays the addresses of an uploaded address book. People choose to whom to send something.
     *
     * Expected GET variables: contactListId - ID of the ContactList
     *
     * @param $args array:
     *     createUrl - the endpoint that calls Index_InvitationFormHelper::processContactListForm()
     *     cancelUrl - the page to go to if the Cancel button is pressed
     *     submitText - text for the submit button
     *     errorHtml - what is wrong with the entries, or null
     */
    public function action_contactList($args) {
        foreach ($args as $key => $value) { $this->{$key} = $value; }
        ContactList::cleanUp();
        $this->contacts = Index_InvitationFormHelper::contacts();
    }

    /**
     * Sends messages to the specified people.
     *
     * Expected POST variables:
     *     inviteOrShare - the current context: "invite" or "share"
     *     groupId - the content ID of the associated Group, or null if none.
     *     eventId - the content ID of the associated Event, or null if none.
     *     docUrl - arbitrary network URL to share
     *     docTitle - URL title
     *     contactList - JSON array of contacts, each an array with keys "name" and "emailAddress"
     *     message - optional custom message
     *     contentId - the associated content ID for share messages; null for invitations
     *     retry - whether to retry if errors occur
     */
    public function action_send() {
        if (! Collective_Jobs::isRunning()) { throw new Exception('Not allowed: this address is only for background jobs'); }
        header('HTTP/1.0 500 Internal Error');
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1013274105)'); }
        if (! User::isMember(XN_Profile::current())) { throw new Exception('Not a member (1209116584)'); }
        $this->_widget->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        $contactList = Index_MessageHelper::instance()->createContactList($_POST);
        if (xg_count($contactList) > 0) {
			XG_Browser::execInEmailContext(array($this,'_sendInvitation'), $contactList);
        }
        if (! $this->exitingWith500) { header('HTTP/1.0 200 OK'); }
    }

	// callback for sending invitations
    public function _sendInvitation($contactList) { # void
		Index_InvitationMode::get($_POST)->send($contactList, $_POST['message'], $_POST['contentId'], array($this, 'onSendError'));
    }

    /**
     * Called when an error occurs in Index_InvitationMode->send().
     *
     * Expected POST variables:
     *     inviteOrShare - the current context: "invite" or "share"
     *     groupId - the content ID of the associated Group, or null if none.
     *     eventId - the content ID of the associated Event, or null if none.
     *     contactList - JSON array of contacts, each an array with keys "name" and "emailAddress"
     *     message - optional custom message
     *     contentId - the associated content ID for share messages; null for invitations
     *     retry - whether to retry if errors occur
     *
     * @param $failedContacts array  contacts that were not processed because of errors
     */
    public function onSendError($failedContacts) {
        if (! $_POST['retry']) { $this->exitWith500(); }
        $onSendErrorProper = new XG_FaultTolerantTask(array($this, 'exitWith500'));
        $onSendErrorProper->add(array($this, 'onSendErrorProper'), array($failedContacts));
        $onSendErrorProper->execute(null);
    }

    /**
     * Called when an error occurs in Index_InvitationMode->send().
     *
     * Expected POST variables:
     *     inviteOrShare - the current context: "invite" or "share"
     *     groupId - the content ID of the associated Group, or null if none.
     *     eventId - the content ID of the associated Event, or null if none.
     *     contactList - JSON array of contacts, each an array with keys "name" and "emailAddress"
     *     message - optional custom message
     *     contentId - the associated content ID for share messages; null for invitations
     *     retry - whether to retry if errors occur
     *
     * @param $failedContacts array  contacts that were not processed because of errors
     */
    public function onSendErrorProper($failedContacts) {
        Index_InvitationFormHelper::send(array(
                'inviteOrShare' => $_POST['inviteOrShare'],
                'groupId' => $_POST['groupId'],
                'eventId' => $_POST['eventId'],
                'contactList' => $failedContacts,
                'message' => $_POST['message'],
                'contentId' => $_POST['contentId'],
                'retry' => false));
    }

    /**
     * Terminates the current action, with a 500 HTTP status code.
     */
    public function exitWith500() {
        error_log('Some messages of the kind "' . $_POST['inviteOrShare'] . '" could not be sent (member ' . XN_Profile::current()->screenName . ')');
        $this->exitingWith500 = true;
        header('HTTP/1.0 500 Internal Error');
        exit;
    }

}

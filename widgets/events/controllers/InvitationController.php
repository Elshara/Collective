<?php

/**
 * Dispatches requests pertaining to invitations.
 */
class Events_InvitationController extends W_Controller {

    /**
     * Constructor.
     *
     * @param   $widget     W_BaseWidget    The Events widget
     */
    public function __construct(W_BaseWidget $widget) {
        parent::__construct($widget);
        EventWidget::init();
    }

    /**
     * Runs code before each action.
     */
    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Events_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Events_InvitationHelper.php');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationFormHelper.php');
        XG_HttpHelper::trimGetAndPostValues();
    }

    /**
     * Displays a form for sending invitations.
     *
     * Expected GET variables:
     *     sent - whether invitations were just sent
     *     noAddressesFound - whether the address import found 0 addresses
     *     creatingEvent - whether the event has just been created
     *     eventId - the content ID of the associated Event.
     *
     * @param $formToOpen string  (optional) which form to open: enterEmailAddresses, inviteFriends, or emailApplication
     * @param $errors array  (optional) HTML error messages, optionally with keys field name
     */
    public function action_new($formToOpen = null, $errors = array()) {
        $this->_widget->includeFileOnce('/lib/helpers/Events_TemplateHelper.php');
        XG_SecurityHelper::redirectIfNotMember();
        $this->event = Event::byId($_GET['eventId']);
        if (! Events_SecurityHelper::currentUserCanSendInvites($this->event)) { return $this->redirectTo(xg_absolute_url('/')); }
        $this->showInvitationsSentMessage = $_GET['sent'];
        $this->showNoAddressesFoundMessage = $_GET['noAddressesFound'];
        $this->creatingEvent = $_GET['creatingEvent'];
        $this->invitationArgs = array(
                'formToOpen' => $formToOpen,
                'errors' => $errors,
                'createUrl' => $this->_buildUrl('invitation', 'create', array('eventId' => $this->event->id, 'creatingEvent' => $this->creatingEvent)),
                'submitText' => xg_text('SEND_INVITATIONS'),
                'friendsTitle' => xg_text('INVITE_FRIENDS'),
                'friendsText' => xg_text('INVITE_YOUR_FRIENDS_TO_EVENTNAME', $this->event->title),
                'unavailableFriends' => Events_InvitationHelper::friendsWhoResponded($this->event));
    }

    /**
     * Processes the form for sending invitations.
     *
     * Expected GET variables:
     *     creatingEvent - whether the event has just been created
     *     eventId - the content ID of the associated group.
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
        $event = Event::byId($_GET['eventId']);
        if (! Events_SecurityHelper::currentUserCanSendInvites($event)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation', array('eventId' => $event->id)); }
        $result = Index_InvitationFormHelper::process(array('inviteOrShare' => 'invite', 'eventId' => $event->id), Events_InvitationHelper::friendsWhoResponded($event));
        if (isset($result['errorHtml'])) { return $this->forwardTo('new', 'invitation', array($_POST['form'], array($result['errorHtml']))); }
        if (isset($result['target'])) { return $this->redirectTo($_GET['creatingEvent'] ? XG_HttpHelper::addParameter($result['target'], 'creatingEvent', 1) : $result['target']); }
        $this->redirectToNext($event);
    }

    /** Goes to the event if it has just been made, and otherwise back to the form. */
    private function redirectToNext($event) {
        if ($_GET['creatingEvent']) {
            $this->redirectTo('show', 'event', array('id' => $event->id));
        } else {
            $this->redirectTo('new', 'invitation', array('sent' => 1, 'eventId' => $event->id));
        }
    }

    /**
     * Displays an AJAX-based form for editing the list of recipients for the invitation.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     creatingEvent - whether the event has just been created
     */
    public function action_editContactList($errorHtml = null) {
        XG_SecurityHelper::redirectIfNotMember();
        $this->event = Event::byId($_GET['eventId']);
        if (! Events_SecurityHelper::currentUserCanSendInvites($this->event)) { return $this->redirectTo(xg_absolute_url('/')); }
        if (! Index_InvitationFormHelper::contacts()) { return $this->redirectTo('new', 'invitation', array('noAddressesFound' => 1, 'eventId' => $this->event->id, 'creatingEvent' => $_GET['creatingEvent'])); }
        $this->invitationArgs = array(
                'errorHtml' => $errorHtml,
                'createUrl' => $this->_buildUrl('invitation', 'createWithContactList', array('contactListId' => $_GET['contactListId'], 'eventId' => $this->event->id, 'creatingEvent' => $_GET['creatingEvent'])),
                'cancelUrl' => $this->_buildUrl('invitation', 'new', array('eventId' => $this->event->id)),
                'submitText' => xg_text('INVITE'));
    }

    /**
     * Processes the Contact List form.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     creatingEvent - whether the event has just been created
     *
     * Expected POST variables:
     *     contacts[] - see XG_FriendPickerHelper::chosenContacts()
     *     message - optional message for the invitation
     */
    public function action_createWithContactList() {
        XG_SecurityHelper::redirectIfNotMember();
        $event = Event::byId($_GET['eventId']);
        if (! Events_SecurityHelper::currentUserCanSendInvites($event)) { return $this->redirectTo(xg_absolute_url('/')); }
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('new', 'invitation', array('eventId' => $event->id)); }
        $result = Index_InvitationFormHelper::processContactListForm(array('inviteOrShare' => 'invite', 'eventId' => $event->id));
        if (isset($result['errorHtml'])) { return $this->forwardTo('editContactList', 'invitation', array($result['errorHtml'])); }
        $this->redirectToNext($event);
    }

}

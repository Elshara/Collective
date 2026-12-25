<?php

class Index_SharingController extends W_Controller {

    /**
     * Runs code before each action.
     */
    protected function _before() {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationFormHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Index_SharingHelper.php');
        XG_HttpHelper::trimGetAndPostValues();
        $_GET['id'] = urldecode($_GET['id']);  // Is this needed?  [Jon Aquino 2007-10-26]
    }

    /**
     * Display the 'share this' page for the specified object
     *
     * Expected GET params:
     *     id - content object ID
     *     sent - whether messages were just sent
     *     noAddressesFound - whether the address import found 0 addresses
     *
     * @param $formToOpen string  (optional) which form to open: enterEmailAddresses, inviteFriends, or emailApplication
     * @param $errors array  (optional) HTML error messages, optionally with keys field name
     */
    public function action_share($formToOpen = null, $errors = array()) {
        if (! $this->_user->isLoggedIn()) { return $this->forwardTo('shareSignedOut'); }
        $this->itemInfo = $this->itemToShare();
        $this->pageTitle = Index_SharingHelper::pageTitle($this->itemInfo);
        $this->showInvitationsSentMessage = $_GET['sent'];
        $this->showNoAddressesFoundMessage = $_GET['noAddressesFound'];
        $this->invitationArgs = array(
                'formToOpen' => $formToOpen,
                'errors' => $errors,
                'createUrl' => $this->_buildUrl('sharing', 'create', $this->itemParameters()),
                'submitText' => xg_text('SEND_MESSAGE'),
                'friendsTitle' => xg_text('SHARE_WITH_FRIENDS'),
                'friendsText' => xg_text('SHARE_THIS_WITH_FRIENDS'),
                'unavailableFriends' => array());
    }

    /**
     * Processes the form for sending invitations.
     *
     * Expected GET params:
     *     id - content object ID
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
        if (! $this->_user->isLoggedIn()) { return $this->forwardTo('shareSignedOut'); }
        $this->itemInfo = $this->itemToShare();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('share', 'sharing', $this->itemParameters()); }
        $result = Index_InvitationFormHelper::process($this->messageArguments());
        if (isset($result['errorHtml'])) { return $this->forwardTo('share', 'sharing', array($_POST['form'], array($result['errorHtml']))); }
        if (isset($result['target'])) { return $this->redirectTo(XG_HttpHelper::addParameters($result['target'], $this->itemParameters())); }
        $this->redirectTo('share', 'sharing', $this->itemParameters(array('sent' => 1)));
    }

    /**
     * Displays an AJAX-based form for editing the list of recipients for the invitation.
     *
     * Expected GET params:
     *     id - content object ID
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     */
    public function action_editContactList($errorHtml = null) {
        if (! $this->_user->isLoggedIn()) { return $this->forwardTo('shareSignedOut'); }
        if (! Index_InvitationFormHelper::contacts()) { return $this->redirectTo('share', 'sharing', $this->itemParameters(array('noAddressesFound' => 1))); }
        $this->itemInfo = $this->itemToShare();
        $this->pageTitle = Index_SharingHelper::pageTitle($this->itemInfo);
        $this->invitationArgs = array(
                'errorHtml' => $errorHtml,
                'createUrl' => $this->_buildUrl('sharing', 'createWithContactList', $this->itemParameters(array('contactListId' => $_GET['contactListId']))),
                'cancelUrl' => $this->_buildUrl('sharing', 'share', $this->itemParameters()),
                'submitText' => xg_text('SEND'));
    }

    /**
     * Processes the Contact List form.
     *
     * Expected GET variables:
     *     contactListId - content ID of a ContactList object
     *     id - content object ID
     *
     * Expected POST variables:
     *     contacts[] - see XG_FriendPickerHelper::chosenContacts()
     *     message - optional message for the invitation
     */
    public function action_createWithContactList() {
        if (! $this->_user->isLoggedIn()) { return $this->forwardTo('shareSignedOut'); }
        $this->itemInfo = $this->itemToShare();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { return $this->redirectTo('share', 'sharing', $this->itemParameters()); }
        $result = Index_InvitationFormHelper::processContactListForm($this->messageArguments());
        if (isset($result['errorHtml'])) { return $this->forwardTo('editContactList', 'sharing', array($result['errorHtml'])); }
        $this->redirectTo('share', 'sharing', $this->itemParameters(array('sent' => 1)));
    }

    /**
     * Displays the page for people who are not signed in: they can copy the address, or use their own e-mail program.
     *
     * Expected GET variables: see itemInfo()
     */
    public function action_shareSignedOut() {
        XG_App::includeFileOnce('/lib/XG_Message.php');
        if ($this->_user->isLoggedIn()) { return $this->redirectTo('share', 'sharing', $this->itemParameters()); }
        $this->itemInfo = $this->itemInfo();
        if (isset($this->itemInfo['object']) && ! Index_SharingHelper::canDisplayToLoggedOut($this->itemInfo['object'])) { throw new Exception('Not allowed (1364920812)'); }
        $this->pageTitle = Index_SharingHelper::pageTitle($this->itemInfo);
        $message = Index_SharingHelper::createMessage($this->itemInfo, null);
        $this->mailToLink = xg_mailto_url('', Index_SharingHelper::subject($this->itemInfo), $message->build(null, null, false));
    }

    /** Returns what Index_InvitationFormHelper::send() needs to know about the page that is shared. */
    private function messageArguments() {
        return array('inviteOrShare' => 'share', 'groupId' => isset($this->itemInfo['object']) ? Index_SharingHelper::groupId($this->itemInfo) : null, 'contentId' => $_GET['id'] ?? null,
                'docUrl' => $_GET['url'] ?? null, 'docTitle' => $_GET['title'] ?? null, 'shareType' => $_GET['type'] ?? null);
    }

    /** Returns information on what is shared, if the current user may share it. Shows an error page otherwise. */
    private function itemToShare() {
        $itemInfo = $this->itemInfo();
        // Pages without an object can be shared by everyone who can see them
        if (isset($itemInfo['object']) && ! Index_SharingHelper::userCanShare($itemInfo['object'])) { throw new Exception('Not allowed (1364920811)'); }
        return $itemInfo;
    }

    /**
     * Returns information on the object or the page that is shared.
     *
     * Expected GET variables: id of a content object; or url, title and type of a page
     *
     * @return array  see Index_SharingHelper::getItemInfo()
     */
    private function itemInfo() {
        $isPage = is_string($_GET['url'] ?? null) && is_string($_GET['title'] ?? null) && is_string($_GET['type'] ?? null);
        $itemInfo = $isPage ? Index_SharingHelper::getPageInfo($_GET['url'], $_GET['title'], $_GET['type']) : Index_SharingHelper::getItemInfo($_GET['id'] ?? null);
        if (! $itemInfo) { throw new Exception('No such item to share'); }
        return $itemInfo;
    }

    /** Returns the parameters of an address that name the object or the page, and those given. */
    private function itemParameters($parameters = array()) {
        return $parameters + array_filter(array_intersect_key($_GET, array('id' => 1, 'url' => 1, 'title' => 1, 'type' => 1)), 'is_string');
    }
}

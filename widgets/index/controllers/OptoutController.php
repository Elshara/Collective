<?php

/**
 * The page behind the unsubscribe link of every e-mail. The code in the link says who it is, so that people
 * need not sign in, and it also works for people who are not members.
 */
class Index_OptoutController extends W_Controller {

    /**
     * Reads the code, which has been made by BlockedContactList::createOptoutCode().
     *
     * @return boolean  whether to go on
     */
    private function readCode() {
        $this->code = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
        $this->info = BlockedContactList::parseOptoutCode($this->code);
        if (! $this->info) {
            $this->error = xg_html('UNSUBSCRIBE_LINK_NOT_VALID');
            $this->render('message');
            return false;
        }
        XG_Cache::profiles($this->info['sender'], $this->info['recipient']);
        $this->senderProfile = $this->info['sender'] === '' ? null : XG_Cache::profiles($this->info['sender']);
        $this->senderName = $this->senderProfile ? xg_username($this->senderProfile) : '';
        $this->recipientProfile = XG_Cache::profiles($this->info['recipient']);
        $this->recipientUser = $this->recipientProfile ? User::load($this->recipientProfile->screenName) : null;
        $this->recipientName = $this->recipientProfile ? xg_username($this->recipientProfile) : $this->info['recipient'];
        return true;
    }

    public function action_overridePrivacy() {
        return true;
    }

    /**
     * Shows what the recipient of an e-mail can do.
     *
     * Mail programs send a POST request here if somebody clicks on their own "Unsubscribe" button (RFC 8058).
     * That stops the kind of e-mail that it was about.
     *
     * Expected GET parameters:
     *     code - see readCode()
     */
    public function action_index() {
        if (! $this->readCode()) { return; }
        if (($_POST['List-Unsubscribe'] ?? '') === 'One-Click') { $this->unsubscribe($this->info['kind'] ?? ''); }
    }

    /** Stops e-mails of the same kind. */
    public function action_blockKind() {
        if (! $this->readCode() || ! $this->isPost()) { return; }
        $this->unsubscribe($this->info['kind'] ?? '');
    }

    /** Stops all e-mails. */
    public function action_blockAll() {
        if (! $this->readCode() || ! $this->isPost()) { return; }
        $this->unsubscribe('');
    }

    /** Stops all e-mails that the member causes who has caused this one. */
    public function action_blockSender() {
        if (! $this->readCode() || ! $this->isPost()) { return; }
        if ($this->senderProfile) {
            BlockedContactList::blockSender($this->info['recipient'], array($this->senderProfile->screenName, $this->senderProfile->email));
            $this->message = xg_html('YOU_HAVE_SUCCESSFULLY_BLOCKED', qh($this->senderName), qh($this->recipientName));
        }
        $this->render('message');
    }

    private function unsubscribe($kind) {
        $this->_widget->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        if ($kind !== '' && $this->recipientProfile) {
            Index_NotificationHelper::turnOff($this->recipientProfile->screenName, $kind);
            $this->message = xg_html('YOU_WILL_NOT_RECEIVE_E_MAILS_LIKE_THIS_ONE');
        } else {
            BlockedContactList::blockAllEmails($this->info['recipient']);
            $this->message = xg_html('YOU_HAVE_SUCCESSFULLY_UNSUBSCRIBED', qh(XN_Application::load()->name), qh($this->recipientName));
        }
        $this->render('message');
    }

    /** Programs that check links open them, too, so that alone must not change anything. */
    private function isPost() {
        if ($_SERVER['REQUEST_METHOD'] == 'POST') { return true; }
        $this->redirectTo('index', 'optout', array('code' => $this->code));
        return false;
    }
}

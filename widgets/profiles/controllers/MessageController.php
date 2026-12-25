<?php

/**
 * Messages between members: the folders with messages, single messages, and the form for writing.
 */
class Profiles_MessageController extends XG_BrowserAwareController {

    protected function _before() {
        XG_SecurityHelper::redirectIfNotMember(null, true);
        XG_App::includeFileOnce('/lib/XG_ValidationHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_MessageHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        $this->folder = in_array($_GET['folder'] ?? null, Profiles_MessageHelper::FOLDERS, true) ? $_GET['folder'] : Profiles_MessageHelper::FOLDER_NAME_INBOX;
        $this->page = max(1, (int) ($_GET['page'] ?? 1));
    }

    public function action_index() { $this->showFolder(Profiles_MessageHelper::FOLDER_NAME_INBOX); }

    public function action_listInbox() { $this->showFolder(Profiles_MessageHelper::FOLDER_NAME_INBOX); }

    public function action_listSent() { $this->showFolder(Profiles_MessageHelper::FOLDER_NAME_SENT); }

    public function action_listArchive() { $this->showFolder(Profiles_MessageHelper::FOLDER_NAME_ARCHIVE); }

    /** Shows the messages of a folder. */
    private function showFolder($folder) {
        if ($folder === Profiles_MessageHelper::FOLDER_NAME_INBOX) { Profiles_MessageHelper::invalidateInboxUnreadMessageCountCache($this->_user->screenName); }
        $this->folder = $folder;
        $this->pageSize = Profiles_MessageHelper::MESSAGE_LIST_PAGE_SIZE;
        $begin = ($this->page - 1) * $this->pageSize;
        list($this->messages, $this->totalMessages, $this->errorMessage) = Profiles_MessageHelper::getMessages($folder, $begin, $begin + $this->pageSize);
        if (! $this->messages && $this->page > 1) { return $this->redirectTo("list$folder", 'message', array('page' => max(1, ceil($this->totalMessages / $this->pageSize)))); }
        $this->otherParties = Profiles_MessageHelper::otherParties($this->messages);
        $this->profiles = XG_Cache::profiles($this->otherParties ? array_unique(array_merge(...array_values($this->otherParties))) : array());
        $this->title = xg_text(strtoupper($folder));
        $this->render('list');
    }

    /** Shows one message. Expected GET variables: id, folder, page (of the folder, to return to it) */
    public function action_show() {
        XG_App::includeFileOnce('/lib/XG_ContactHelper.php');
        $this->message = Profiles_MessageHelper::loadMessage($_GET['id'] ?? null);
        $this->profiles = Profiles_MessageHelper::cacheMessageProfiles($this->message);
        $this->title = Profiles_MessageHelper::formatSubjectForDisplay($this->message->subject);
        $this->isOwn = strcasecmp($this->message->sender, $this->_user->screenName) === 0;
        $this->isBlocked = ! $this->isOwn && (BlockedContactList::isSenderBlocked($this->_user->screenName, $this->message->sender)
                || XG_ContactHelper::getFriendStatusFor($this->_user->screenName, $this->message->sender) === XN_Profile::BLOCKED);
        $this->canReply = ! $this->isOwn && is_object($this->profiles[$this->message->sender]);
        if (! $this->message->read) { Profiles_MessageHelper::markMessagesAsRead(array($this->message->id)); }
    }

    /**
     * Moves, deletes or marks messages, or blocks their senders.
     *
     * Expected GET variables: folder and page, to return to; id of a single message
     * Expected POST variables: ids[] and operation (markRead, markUnread, archive, inbox, delete, blockSender)
     */
    public function action_update() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { throw new Exception('Not a POST (1207708126)'); }
        $ids = array_filter((array) ($_POST['ids'] ?? $_GET['id'] ?? array()), 'is_string');
        $operation = $_POST['operation'] ?? '';
        if ($ids && $operation === 'markRead') {
            Profiles_MessageHelper::markMessagesAsRead($ids);
        } elseif ($ids && $operation === 'markUnread') {
            Profiles_MessageHelper::markMessagesAsUnread($ids);
        } elseif ($ids && $operation === 'archive') {
            Profiles_MessageHelper::archiveMessages($ids);
            if ($this->folder === Profiles_MessageHelper::FOLDER_NAME_SENT) { Profiles_MessageHelper::markMessagesAsRead($ids); }
            XG_ActionHelper::notice(xg_text('STATUS_MESSAGE_ARCHIVE'));
        } elseif ($ids && $operation === 'inbox') {
            Profiles_MessageHelper::moveMessages($ids, Profiles_MessageHelper::FOLDER_NAME_INBOX);
            XG_ActionHelper::notice(xg_text('STATUS_MESSAGE_MOVETOINBOX'));
        } elseif ($ids && $operation === 'delete') {
            Profiles_MessageHelper::deleteMessages($ids);
            XG_ActionHelper::notice(xg_text('STATUS_MESSAGE_DELETE'));
        } elseif ($ids && $operation === 'blockSender') {
            $senders = array();
            foreach ($ids as $id) { $senders[mb_strtolower(Profiles_MessageHelper::loadMessage($id)->sender)] = Profiles_MessageHelper::loadMessage($id)->sender; }
            unset($senders[mb_strtolower($this->_user->screenName)]);
            foreach ($senders as $screenName) { Profiles_FriendHelper::blockMessagesAndDeleteFriendRequests($screenName); }
            XG_ActionHelper::notice(xg_text($senders ? 'STATUS_MESSAGE_BLOCKSENDER' : 'YOU_CANNOT_BLOCK_SELF'));
        }
        $this->redirectTo('list' . $this->folder, 'message', $this->page > 1 ? array('page' => $this->page) : null);
    }

    // Writing ------------------------------------------------------------------------------------------

    /**
     * Shows the form for a new message.
     *
     * Expected GET variables:
     *     screenName - the only recipient (optional)
     *     recipient - recipients that can be changed: screen names or e-mail addresses, separated by commas (optional)
     *     allFriends - 1 for a message to all friends (optional)
     */
    public function action_new() {
        if (is_string($_GET['screenName'] ?? null) && $_GET['screenName'] !== '') { return $this->action_newFromProfile(); }
        $given = is_array($_GET['recipient'] ?? null) ? $_GET['recipient'] : explode(',', (string) ($_GET['recipient'] ?? ''));
        $given = array_filter(array_map('trim', array_filter($given, 'is_string')));
        $profiles = XG_Cache::profiles($given);
        $recipients = array();
        foreach ($given as $recipient) {
            if (isset($profiles[$recipient])) { $recipients[] = $profiles[$recipient]->screenName; } elseif (XG_ValidationHelper::isValidEmailAddress($recipient)) { $recipients[] = $recipient; }
        }
        $this->showForm(Profiles_MessageHelper::COMPOSE_NEW, $recipients);
    }

    /** Shows the form for a message to one member. Expected GET variables: screenName, target (the page to go to afterwards) */
    public function action_newFromProfile() {
        $user = User::load((string) ($_GET['screenName'] ?? ''));
        if (! $user || ! User::isMember($user)) { return XG_App::showNotFound(); }
        XG_App::includeFileOnce('/lib/XG_ContactHelper.php');
        if (! XG_SecurityHelper::currentUserCanSendMessageTo($user->title, XG_ContactHelper::getFriendStatusFor($this->_user->screenName, $user->title))) { throw new Exception('Not allowed: only friends and administrators can be written to'); }
        $this->fixedRecipient = $user->title;
        $this->showForm(Profiles_MessageHelper::COMPOSE_NEW, array($user->title));
    }

    /** Shows the form for a reply. Expected GET variables: id, folder, page, replyAll (1 to include all other recipients) */
    public function action_reply() {
        $this->message = Profiles_MessageHelper::loadMessage($_GET['id'] ?? null);
        $recipients = array_merge(array($this->message->sender), empty($_GET['replyAll']) ? array() : (array) $this->message->recipients);
        $this->showForm(Profiles_MessageHelper::COMPOSE_REPLY, Profiles_MessageHelper::uniqueRecipients($recipients, XG_Cache::profiles($recipients)));
    }

    /** Shows the form for sending a message to other people. Expected GET variables: id, folder, page */
    public function action_forward() {
        $this->message = Profiles_MessageHelper::loadMessage($_GET['id'] ?? null);
        $this->showForm(Profiles_MessageHelper::COMPOSE_FORWARD, array());
    }

    /**
     * @param $action string  a constant of Profiles_MessageHelper
     * @param $recipients array  screen names or e-mail addresses
     * @param $errors array  what is wrong with the entries: name of the field => HTML
     */
    private function showForm($action, $recipients, $errors = array()) {
        $this->action = $action;
        $this->recipients = $recipients;
        $this->errors = $errors;
        $this->allFriends = ($_GET['allFriends'] ?? '') === '1';
        $this->profiles = XG_Cache::profiles($this->message ? array_merge($recipients, array($this->message->sender), (array) $this->message->recipients) : $recipients);
        $this->title = xg_text($action === Profiles_MessageHelper::COMPOSE_NEW ? ($this->fixedRecipient ? 'SEND_A_MESSAGE' : 'COMPOSE') : strtoupper($action));
        $this->render('compose');
    }

    /**
     * Sends a message.
     *
     * Expected GET variables:
     *     action - new, reply or forward
     *     id - the message that is replied to or forwarded
     *     folder, page or target - where to go afterwards
     *     allFriends - 1 for a message to all friends
     * Expected POST variables: subject, message, and those of Profiles_MessageHelper::recipientsFromForm()
     */
    public function action_send() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return $this->redirectTo('new'); }
        XG_HttpHelper::trimGetAndPostValues();
        $action = in_array($_GET['action'] ?? null, array(Profiles_MessageHelper::COMPOSE_REPLY, Profiles_MessageHelper::COMPOSE_FORWARD), true) ? $_GET['action'] : Profiles_MessageHelper::COMPOSE_NEW;
        $this->message = $action === Profiles_MessageHelper::COMPOSE_NEW ? null : Profiles_MessageHelper::loadMessage($_GET['id'] ?? null);
        $this->fixedRecipient = is_string($_POST['fixedRecipient'] ?? null) ? $_POST['fixedRecipient'] : null;
        if ($this->fixedRecipient && ! User::isMember($this->fixedRecipient)) { throw new Exception('No such member'); }
        list($recipients, $rejected) = Profiles_MessageHelper::recipientsFromForm($action === Profiles_MessageHelper::COMPOSE_REPLY ? array_merge(array($this->message->sender), (array) $this->message->recipients) : array());
        $limit = Profiles_MessageHelper::MAX_NUMBER_OF_RECIPIENTS;
        $errors = array();
        if ($rejected) {
            $errors['recipients'] = xg_html('SORRY_INVALID_EMAIL_ADDRESSES') . ' ' . xnhtmlentities(implode(', ', array_slice($rejected, 0, 5)));
        } elseif (! $recipients) {
            $errors['recipients'] = xg_html('PLEASE_ENTER_AT_LEAST_ONE_RECIPIENT');
        } elseif (count($recipients) > $limit) {
            $errors['recipients'] = xg_html('SORRY_ENTERED_N_RECIPIENTS', $limit, count($recipients) - $limit);
        }
        $text = str_replace("\r\n", "\n", (string) $_POST['message']);
        if ($text === '' && $action !== Profiles_MessageHelper::COMPOSE_FORWARD) { $errors['message'] = xg_html('PLEASE_ENTER_A_MESSAGE'); }
        if (! $errors && ! XG_SecurityHelper::countMailsToOutsiders(count(preg_grep('/@/', $recipients)))) { $errors['recipients'] = xg_html('TOO_MANY_EMAILS_TODAY'); }
        if (! $errors) {
            $subject = $this->message ? $this->message->subject : (string) ($_POST['subject'] ?? '');
            if ($this->message) { $text .= "\n\n" . Profiles_MessageHelper::addQuotedMessage($this->message); }
            try {
                Profiles_MessageHelper::sendMessage($recipients, $subject, $text, $action === Profiles_MessageHelper::COMPOSE_REPLY ? $this->message->id : null);
            } catch (Exception $e) {
                $errors['message'] = xnhtmlentities($e->getMessage());
            }
        }
        if ($errors) { return $this->showForm($action, array_filter((array) ($_POST['presetRecipients'] ?? array()), 'is_string'), $errors); }
        XG_ActionHelper::notice(xg_text('YOUR_MESSAGE_WAS_SENT'));
        $this->redirectTo(is_string($_GET['target'] ?? null) && $_GET['target'] !== '' ? $_GET['target'] : $this->_buildUrl('message', 'list' . $this->folder, $this->page > 1 ? array('page' => $this->page) : null));
    }
}

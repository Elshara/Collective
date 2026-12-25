<?php

/**
 * Useful functions for working with messages.
 *
 * @see Confluence: In-Network Messages and Friend Requests v1
 */
class Profiles_MessageHelper {

    /** Maximum number of characters for the subject line */
    const MAX_SUBJECT_LENGTH = 100;

    /** Maximum number of characters that can be entered */
    const MAX_MESSAGE_LENGTH = 10000;

    /** Maximum number of characters including the messages that are quoted */
    const MAX_LENGTH_WITH_QUOTES = 50000;

    /** Maximum number of recipients per message */
    const MAX_NUMBER_OF_RECIPIENTS = 100;

    const FOLDER_NAME_INBOX = 'Inbox';
    const FOLDER_NAME_SENT = 'Sent';
    const FOLDER_NAME_ARCHIVE = 'Archive';

    /** Messages from applications. No page shows them. */
    const FOLDER_NAME_ALERTS = 'Alerts';

    /** The folders that members can open */
    const FOLDERS = array(self::FOLDER_NAME_INBOX, self::FOLDER_NAME_SENT, self::FOLDER_NAME_ARCHIVE);

    /** Kinds of new messages */
    const COMPOSE_NEW = 'new';
    const COMPOSE_REPLY = 'reply';
    const COMPOSE_FORWARD = 'forward';

    /** Number of messages shown on each page of a folder */
    const MESSAGE_LIST_PAGE_SIZE = 50;

    /** Maximum number of recipients to display before the others are folded */
    const MAX_RECIPIENTS_TO_DISPLAY = 5;

    /** Number of seconds to cache the inbox unread count. */
    const INBOX_UNREAD_MESSAGE_COUNT_CACHE_MAX_AGE = 300;

    /** static var to store inbox unread message count */
    private static $_inboxUnreadMessageCount = null;

    /**
     * Queries the given range of messages.
     * The body of each XN_Message will be empty.
     *
     * @param $folder string  the name of the folder, e.g., Inbox
     * @param $begin integer  the start index (inclusive)
     * @param $end integer  the end index (exclusive)
     * @return array  the XN_Messages, the total count, and what went wrong (or null)
     */
    public static function getMessages($folder, $begin, $end) {
        $query = XN_Query::create('Message')->filter('folder', '=', $folder)->begin($begin)->end($end)->alwaysReturnTotalCount(TRUE);
        try {
            $messages = $query->execute();
        } catch (Exception $e) {
            return array(array(), 0, (preg_match('/Invalid folder/u', $e->getMessage()) ? xg_text('UNKNOWN_FOLDER_NAME', $folder) : xg_text('ERROR_OPENING_FOLDER', $folder)));
        }

        return array($messages, $query->getTotalCount(), NULL);
    }

    /**
     * Returns the number of unread messages in the user's Inbox
     *
     * @param $forceRequest boolean  force multiple requests to occur
     *
     * @return integer  number of unread messages in the user's Inbox
     */
    public static function getInboxUnreadMessageCount($forceRequest = false) {
        XG_App::includeFileOnce('/lib/XG_CacheHelper.php');
        if (is_null(self::$_inboxUnreadMessageCount) || $forceRequest) {
            self::$_inboxUnreadMessageCount = XG_CacheHelper::instance()->get(
                                                self::inboxUnreadMessageCountCacheId(XN_Profile::current()->screenName),
                                                null,
                                                XG_App::constant('Profiles_MessageHelper::INBOX_UNREAD_MESSAGE_COUNT_CACHE_MAX_AGE'),
                                                function() {
                                                    $count = XN_MessageFolder::get(Profiles_MessageHelper::FOLDER_NAME_INBOX)->unreadCount;
                                                    if (is_array($count)) { throw new Exception(reset($count)); }
                                                    return $count;
                                                });
        }
        return self::$_inboxUnreadMessageCount;
    }

    /**
     * Clears the cached inbox unread message count for the given user.
     *
     * @param $screenName string  the user's screen name
     */
    public static function invalidateInboxUnreadMessageCountCache($screenName) {
        XN_Cache::remove(self::inboxUnreadMessageCountCacheId($screenName));
    }

    /**
     * Cache ID for the given user's unread inbox count
     *
     * @param $screenName string  the user's screen name
     */
    protected static function inboxUnreadMessageCountCacheId($screenName) {
        return 'inbox-unread-message-count-' . $screenName;
    }

    /**
     * Creates a new message.
     *
     * @param $recipients array  screen names and email addresses
     * @param $subject string  the subject line
     * @param $body string  the plain-text message
     * @param $inReplyTo string  ID of the message that this one answers, or null
     */
    public static function sendMessage($recipients, $subject, $body, $inReplyTo = null) {
        $subject = mb_substr($subject, 0, self::MAX_SUBJECT_LENGTH);
        $body = mb_substr($body, 0, self::MAX_LENGTH_WITH_QUOTES);
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MessageHelper.php');
        Index_MessageHelper::send($subject, $body, $recipients, self::FOLDER_NAME_INBOX, $inReplyTo);
    }

    /**
     * Retrieves the XN_Message with the given ID.
     *
     * @param $id  message ID
     * @return XN_Message  the message
     */
    public static function loadMessage($id) {
        $result = XN_Message::load($id);
        if (is_array($result)) { throw new Exception(reset($result)); }
        return $result;
    }

    /**
     * Returns the people to show for each message in a list: its sender, or some of its recipients if the current
     * user has sent it. The archive may contain both.
     *
     * @param $messages array  XN_Messages
     * @return array  ID of the message => screen names and e-mail addresses
     */
    public static function otherParties($messages) {
        $otherParties = array();
        foreach ($messages as $message) {
            $isOwn = in_array($message->sender, array(XN_Profile::current()->screenName, XN_Profile::current()->email), true);
            $otherParties[$message->id] = $isOwn ? array_slice((array) $message->recipients, 0, 3) : array($message->sender);
        }
        return $otherParties;
    }

    /**
     * Cache the profiles of the sender and all recipients of a message
     *
     * @param $message XN_Message  the message for which the sender's and all recipients' profiles will be cached
     *
     * @return array(XN_Profile)  the profiles of the sender and all recipients
     */
    public static function cacheMessageProfiles($message) {
        $screenNames = array();
        $screenNames[$message->sender] = 1;
        foreach ($message->recipients as $recipient) {
            $screenNames[$recipient] = 1;
        }
        return XG_Cache::profiles(array_keys($screenNames));
    }

    /**
     * Moves the XN_Messages to the specified folder
     *
     * @param $ids array(message ID)  the ids of the messages to move to the specified folder
     * @param $folder string  the folder to move the messages to
     */
    public static function moveMessages($ids, $folder) {
		$result = XN_MessageFolder::get($folder)->move($ids);
        if (is_array($result)) { throw new Exception(reset($result)); }
        if (xg_count($ids) > 0) {
            self::invalidateInboxUnreadMessageCountCache(XN_Profile::current()->screenName);
        }
    }

    /**
     * Moves the XN_Messages to the Archive folder.
     *
     * @param $ids array(message ID)  the ids of the messages to move to the Saved folder
     */
    public static function archiveMessages($ids) {
        return self::moveMessages($ids, self::FOLDER_NAME_ARCHIVE);
    }

    /**
     * Deletes the XN_Message.
     *
     * @param $id  message ID
     */
    public static function deleteMessages($ids) {
        $result = XN_Message::delete($ids);
        if (is_array($result)) { throw new Exception(reset($result)); }
        if (xg_count($ids) > 0) {
            self::invalidateInboxUnreadMessageCountCache(XN_Profile::current()->screenName);
        }
    }

    /**
     * Mark messages as read
     *
     * @param $ids array(message ID)  the ids of the messages to mark as read
     */
    public static function markMessagesAsRead($ids) {
        self::markMessagesAsReadProper($ids, TRUE);
    }

    /**
     * Mark messages as unread
     *
     * @param $ids array(message ID)  the ids of the messages to mark as unread
     */
    public static function markMessagesAsUnread($ids) {
        self::markMessagesAsReadProper($ids, FALSE);
    }

    /**
     * Mark messages as read or unread
     *
     * @param $ids array(message ID)  the ids of the messages to mark as read or unread
     * @param $read boolean  whether the message has been viewed
     */
    private static function markMessagesAsReadProper($ids, $read) {
        // TODO: Load the messages with a single query. Need the core to support an "id in" filter. [Jon Aquino 2008-08-01]
        foreach ($ids as $id) {
            $message = XN_Message::load($id);
            $message->read = $read;
            $message->save();
        }
        if (xg_count($ids) > 0) {
            self::invalidateInboxUnreadMessageCountCache(XN_Profile::current()->screenName);
        }
    }

    /**
     * Returns the HTML of a message. Lines that begin with ">" are quotations of earlier messages.
     *
     * @param $message string  the text
     * @param $isQuotation boolean  whether the whole text is shown as a quotation. The quotations in it are not folded then
     * @return string  HTML
     */
    public static function formatMessageForDisplay($message, $isQuotation = false) {
        $html = '';
        $level = 0;
        $isHead = false;
        $head = array();
        $isStart = true;
        foreach (explode("\n", str_replace("\r", '', (string) $message)) as $line) {
            $newLevel = preg_match('/^((?:\s*>)+) ?(.*)$/u', $line, $matches) ? substr_count($matches[1], '>') : 0;
            if ($newLevel) { $line = $matches[2]; }
            if ($newLevel !== $level) {
                // Older messages are folded, so that the new text stands out
                for (; $level < $newLevel; $level++) { $html = rtrim($html) . ($level === 0 && ! $isQuotation ? '<details class="xg_earlier"><summary>' . xg_html('EARLIER_MESSAGES') . '</summary>' : '') . '<blockquote>'; }
                for (; $level > $newLevel; $level--) { $html .= '</blockquote>' . ($level === 1 && ! $isQuotation ? '</details>' : ''); }
                $isHead = $level > 0;
                $head = array();
                $isStart = true;
            }
            if ($isHead && preg_match('/^(Date|From|To):\s+(.+)$/u', $line, $matches)) {
                $head[$matches[1]] = trim($matches[2]);
                if (count($head) < 3) { continue; }
                $recipients = preg_split('/\s*,\s*/u', $head['To']);
                $last = array_pop($recipients);
                $html .= '<p>' . xg_html('FROM_SENDER_TO_RECIPIENT_STYLED', count($recipients) + 1, 'class="xg_lightfont"', xnhtmlentities($head['From']), 'class="xg_lightfont"', 'class="xg_lightfont"', implode(xg_html('RECIPIENT_SEPARATOR'), array_map('xnhtmlentities', $recipients)), xnhtmlentities($last))
                        . ' <small class="xg_lightfont">' . xg_html('SENT_T', strtotime($head['Date']) === false ? xnhtmlentities($head['Date']) : xg_elapsed_time($head['Date'])) . '</small></p>';
                $isHead = false;
                continue;
            }
            if ($isStart && trim($line) === '') { continue; }
            $isHead = $isStart = false;
            $html .= xg_linkify(xnhtmlentities($line)) . "<br>\n";
        }
        for (; $level > 0; $level--) { $html .= '</blockquote>' . ($level === 1 && ! $isQuotation ? '</details>' : ''); }
        return preg_replace('@(<br>\s*)+(?=</?(?:details|blockquote)|$)@', '', $html);
    }

    /**
     * loads and formats users (for display) associated with the specified message.
     * if the current user is the sender/recipient, his/her name is xg_text('YOU')
     * instead of his/her profile full name unless useYou is set to false.
     *
     * @param message XN_Message  the message for which to load and format the users
     * @param profiles Array(user => XN_Profile)  associative array mapping screenName/email to XN_Profile
     * @param useYou boolean  if a sender or recipient matches the current user substitute xg_text('YOU') (default: true)
     * @param linkNames boolean  if a sender or recipient is not the current user whether to return hyperlinked names (default: true)
     *
     * @return Array(sender, Array(recipients))  the formatted sender and array of formatted recipients
     */
    public static function loadFormattedMessageUsers($message, $profiles = null, $useYou = true, $linkNames = true) {
        if (! $message) { return array(null, null); }

        if (is_null($profiles)) {
            $profiles = Profiles_MessageHelper::cacheMessageProfiles($message);
        }

        $sender = strtolower(XN_Profile::current()->screenName) === strtolower($message->sender) ?    /** @non-mb */
                                    ($useYou ? xg_html('YOU') : xnhtmlentities(XG_UserHelper::getFullName(XN_Profile::current()))) :
                                    ($linkNames ? xg_userlink($profiles[$message->sender]) : xnhtmlentities(XG_UserHelper::getFullName($profiles[$message->sender])));
        $recipientList = array();
        foreach ($message->recipients as $recipient) {
            $screenName = array_key_exists($recipient, (array) $profiles) ?
                                $profiles[$recipient]->screenName :
                                null;
            array_push($recipientList, strtolower(XN_Profile::current()->screenName) === strtolower($screenName) ?    /** @non-mb */
                                ($useYou ? xg_html('YOU') : xnhtmlentities(XG_UserHelper::getFullName(XN_Profile::current()))) :
                                (! is_null($screenName) ?
                                        ($linkNames ? xg_userlink($profiles[$recipient]) : xnhtmlentities(XG_UserHelper::getFullName($profiles[$recipient]))) :
                                        $recipient));
        }

        return array($sender, $recipientList);
    }

    /**
     * returns text quoting the reference message including headers
     *
     * @param $message XN_Message  the reference message
     *
     * @return string  quoted text of the referenced message including headers
     */
    public static function addQuotedMessage($message) {
        list ($sender, $recipients) = self::loadFormattedMessageUsers($message, null, false, false);
        $date = date("r", strtotime($message->createdDate));
        $quoted = "> Date: $date\n> From: $sender\n> To: " . implode(xg_text('RECIPIENT_SEPARATOR'), (array) $recipients) . "\n>\n";

        // remove trailing newline/CRs
        $body = preg_replace('/[\r\n]+$/u', '', $message->body);
        foreach (explode("\n", $body) as $line) {
            $quoted .= "> " . $line . "\n";
        }
        return $quoted;
    }

    /**
     * returns the formatted body excerpt (excludes the quoted portion if present)
     *
     * @param $excerpt string  the message excerpt
     *
     * @return string  formatted body excerpt
     */
    public static function formatBodyExcerpt($excerpt) {
        $formattedExcerpt = '';
        $lines = explode("\n", $excerpt);
        $numLines = count($lines);
        $stop = false;
        for ($i = 0; ($i < $numLines) && ! $stop; $i++) {
            $line = $lines[$i];
            if (! preg_match('/^\s*>/u', $line)) {
                $formattedExcerpt .= $line . "\n";
            } else {
                $formattedExcerpt .= "...";
                $stop = true;
            }
        }
        return $formattedExcerpt;
    }

    /**
     * Removes recipients who are listed twice, and the current user.
     *
     * @param $recipients array  screen names and e-mail addresses
     * @param $profiles array  screen name or e-mail address => XN_Profile
     * @return array  screen names and e-mail addresses
     */
    public static function uniqueRecipients($recipients, $profiles) {
        $uniqueRecipients = array();
        foreach ($recipients as $recipient) {
            $key = mb_strtolower(is_object($profiles[$recipient] ?? null) ? $profiles[$recipient]->screenName : $recipient);
            // The first one is the sender of the message that is answered. People may write to themselves
            if (! $uniqueRecipients || strcasecmp($key, (string) XN_Profile::current()->screenName) !== 0) { $uniqueRecipients[$key] = $uniqueRecipients[$key] ?? $recipient; }
        }
        return array_values($uniqueRecipients);
    }

    /**
     * Explodes the list of recipients.
     *
     * @param $list string  a list of screen names or email addresses, delimited by commas, whitespace, and semicolons
     * @param array  the corresponding array
     */
    /**
     * Returns the recipients that were chosen in the form for writing.
     *
     * Expected POST variables, all of them optional:
     *     fixedRecipient - screen name of the only recipient
     *     presetRecipients[] - screen names and e-mail addresses that were suggested
     *     recipients - text with e-mail addresses
     *     friends[] and friendSet - see XG_FriendPickerHelper
     *
     * @param $known array  screen names of people who may be written to in any case, because they have taken part in the conversation
     * @return array  screen names and e-mail addresses; entries that are neither
     */
    public static function recipientsFromForm($known = array()) {
        XG_App::includeFileOnce('/lib/XG_ValidationHelper.php');
        $isText = static fn ($value) => is_string($value) && trim($value) !== '';
        $entries = array_merge(array_filter(array($_POST['fixedRecipient'] ?? null), $isText), array_filter((array) ($_POST['presetRecipients'] ?? array()), $isText),
                self::parseRecipientList((string) ($_POST['recipients'] ?? '')));
        $profiles = XG_Cache::profiles($entries);
        $recipients = $rejected = $members = array();
        foreach ($entries as $entry) {
            if (XG_ValidationHelper::isValidEmailAddress($entry)) { $recipients[] = $entry; } elseif (is_object($profiles[$entry] ?? null)) { $members[] = $profiles[$entry]->screenName; } else { $rejected[] = $entry; }
        }
        $strangers = array_udiff($members, $known, 'strcasecmp');
        if ($strangers) {
            XG_App::includeFileOnce('/lib/XG_ContactHelper.php');
            User::loadMultiple($strangers);
            $relationships = XG_ContactHelper::getFriendStatusFor(XN_Profile::current()->screenName, $strangers);
            foreach ($strangers as $screenName) {
                if (! XG_SecurityHelper::currentUserCanSendMessageTo($screenName, $relationships[$screenName])) { throw new Exception('Not allowed: only friends and administrators can be written to'); }
            }
        }
        $recipients = array_merge($members, $recipients, XG_FriendPickerHelper::chosen());
        return array(self::uniqueRecipients($recipients, XG_Cache::profiles($recipients)), $rejected);
    }

    /** Splits a text with names or addresses. */
    protected static function parseRecipientList($list) {
        $results = array();
        foreach (preg_split('@[\s,;]+@u', $list) as $recipient) {
            if ($recipient) { $results[] = $recipient; } // BAZ-9860 [Jon Aquino 2008-09-18]
        }
        return $results;
    }

    /**
     * Displays the subject unless it's blank, then display NO_SUBJECT_PAREN
     *
     * @param subject string  the input subject
     *
     * @return string  the display subject
     */
    public static function formatSubjectForDisplay($subject) {
        $subject = ! is_null($subject) ? trim($subject) : '';
        if (mb_strlen($subject)) {
            return $subject;
        } else {
            return xg_text('NO_SUBJECT_PAREN');
        }
    }

}

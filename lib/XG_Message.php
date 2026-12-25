<?php

XG_App::includeFileOnce('/lib/XG_HttpHelper.php');
XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');

/**
 * An e-mail that the network sends. An instance contains just the content; the recipient is supplied when
 * the message is sent.
 *
 * XG_MessageLayout turns the template in lib/XG_Message into a plain text and an HTML version. E-mails
 * always come from the network's own address, as receivers reject those that claim to come from somebody
 * else's, and leave after the page has been sent: see Collective_Mailer.
 */
abstract class XG_Message {
//** Static part
    /** Whether the message tester is being used: everything goes to the current user. */
    public static $testing = false;

    /** Whether to store messages (for testing) instead of sending them. */
    public static $storeInsteadOfSend = false;
    public static $allowCaching = true;

    /** Messages stored for the message tester: arrays with to, subject, headers, text_body and html_body. */
    public static $storedMessages = array();

    /** Stands for each recipient's own link in a message that goes to a list. */
    const UNSUBSCRIBE_LINK = '<@unsubscribe_link@>';

    /** How many members of a list are served at once, and how many e-mails may be waiting before the next ones are added. */
    const LIST_PORTION = 100;
    const LIST_QUEUE = 200;

    /**
     * Returns a To header based on the given screen-name or email address.
     *
     * @param $screenNameOrEmail string  an email address or username
     * @return string  a To header, e.g., "Jonathan Aquino" <jon@example.com>
     */
    public static function formatEmailAddress($screenNameOrEmail) {
        return self::formatEmailAddressProper($screenNameOrEmail, XG_Cache::profiles($screenNameOrEmail));
    }

    /**
     * Returns whether the given email address looks like a screen-name-based
     * pseudo-email-address of the form screenname@users. Collective_Mailer
     * converts these email addresses to real email addresses.
     *
     * @param $emailAddress  the email address to check
     * @return boolean  whether the email address is of the form screenname@users
     */
    public static function isPseudoEmailAddress($emailAddress) {
        return mb_substr((string) $emailAddress, -6) == '@users';
    }

    /**
     * Converts the screen name to a pseudo-email-address that Collective_Mailer
     * knows to convert to a real email address.
     *
     * @param $screenName string  the screen name of the recipient
     * @return string  the screen name with "@users" appended
     */
    public static function pseudoEmailAddress($screenName) {
        return $screenName . '@users';
    }

    /**
     * Returns a To header based on a profile.
     *
     * @param $screenNameOrEmail string  an email address or username
     * @param XN_Profile  the corresponding profile object, if any
     * @return string  a To header, e.g., "Jonathan Aquino" <jon@users>
     */
    protected static function formatEmailAddressProper($screenNameOrEmail, $profile) {
        $email = mb_strpos($screenNameOrEmail, '@') === false ? self::pseudoEmailAddress($screenNameOrEmail) : $screenNameOrEmail;
        if (! $profile) { return $email; }
        $fullName = $profile instanceof XN_Profile ? XG_UserHelper::getFullName($profile) : $profile->fullName;
        return $fullName == $profile->screenName ? $email : Collective_Mailer::format($fullName, $email);
    }

    /**
     * Returns the address that e-mails of the network come from.
     *
     * @param $name string  the name to show with it, or null for "<network> Notifications"
     * @return string  the From header, e.g., "Knitters Notifications" <noreply@example.com>
     */
    public static function siteReturnAddress($name = null) {
        return Collective_Mailer::format($name === null ? XN_Application::load()->name . ' ' . xg_text('NOTIFICATIONS') : $name, Collective_Mailer::sender());
    }

    protected static function prepareThumbnailUrl($url, $width = 240) {
        return isset($url) ? XG_HttpHelper::addParameter($url, 'width', $width) : null;
    }

//** Dynamic part
    /**
     * Properties of a single message instance
     */
    protected $_data = array('subject' => null, 'body' => null, 'url' => null, 'anchor' => null);
    protected $_message;

    /**
     * Which message template to use
     */
    protected $_template = 'message';

    /**
     * The attribute of the User object with which members choose whether they want this kind of message.
     * One-click unsubscribe links switch it off. Empty if there is no such choice.
     */
    protected $_preference = '';

    /** How soon the e-mail is sent if many are waiting: 0 (last) to 9 (at once). See Collective_Mailer. */
    protected $_priority = 5;

    /** Whether recipients can turn off this kind of e-mail. False for those about the security of an account. */
    protected $_isOptional = true;

    /**
     * Build a new message. At a minimum a message needs a subject and a body
     * @param $subject string
     * @param $body string
     */
    public function __construct($subjectOrParams = array(), $body = null) {
        if (is_array($subjectOrParams)) {
            $this->_data = array_merge($this->_data, $subjectOrParams);
        } else {
            $this->_data['subject'] = $subjectOrParams;
            $this->_data['body'] = $body;
        }
        // BAZ-2399
        $this->_data['body'] = html_entity_decode((string) $this->_data['body'], ENT_QUOTES, 'UTF-8');
        $this->_data['subject'] = html_entity_decode((string) $this->_data['subject'], ENT_QUOTES, 'UTF-8');
    }

    /**
     * Any property that's been put into $_data is available
     * @param $property string
     */
    public function __get($property) {
        if (array_key_exists($property, (array) $this->_data)) {
            return $this->_data[$property];
        } else {
            throw new Exception("Unknown " . get_class($this) . "property: $property");
        }
    }

    public function __isset($property) {
        return isset($this->_data[$property]);
    }

    /**
     * Produce a nice, stringified version useful in error messages
     */
    public function summary() {
        return "[$this->subject][" . mb_substr($this->body, 0, 20) . ']';
    }

    public function setTemplate($template) {
        $this->_template = $template;
    }

    /**
     * Returns whether the recipient wants to get this message.
     *
     * @param $user XN_Content|W_Content|string  a User object, screen name or e-mail address
     */
    protected function canSendMessage($user) {
        // If the destination is not a member, all we know is whether the address has been blocked
        if (! $userObject = $this->_userFor($user)) { return true; }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        return $userObject->my->emailNeverPref != 'Y' && Index_NotificationHelper::isWanted($userObject, $this->_preference);
    }

    /** Returns the User object for a User object, screen name or e-mail address, or null if there is none. */
    protected function _userFor($user) {
        if ($user instanceof XN_Content || $user instanceof W_Content) { return $user; }
        $profile = $user instanceof XN_Profile ? $user : XG_Cache::profiles($user);
        return $profile ? User::load($profile) : null;
    }

//** Overloads
    /** public function send() -- implement it with any arguments. See examples in XG_Messages.php */

    /**
     *  Returns cached message. Currently does nothing. Overload it if you want.
     *  You can post-process cached message (for example you can do str_replace()).
     *
     *	@param		$to		string
     *	@return		struct{text_body,html_body}
     */
    protected function _getCachedMessage($to) {
        // do nothing.
    }

    /**
     *  Add rendered message to cache for reusing. Currently does nothing. Overload it if you want.
     *  After adding message to cache message can be post-processed.
     *
     *	@param		$to		string
     *	@param		$message struct{text_body,html_body}
     *  @return     struct{text_body,html_body}
     */
    protected function _setCachedMessage($to, $message) {
        return $message;
    }

    /**
     *  Initialize Message-specific data. Overload it if you need to prepare some data for templates.
     *
     *	@param		$to		string
     *  @return     void
     */
    protected function _initTemplateData($to) {
        // do nothing.
    }

//** Implementation
    /**
     *  Creates common data that is used across all templates.
     *  Accessible via $message variable inside templates.
     *
     *  @return     void
     */
    protected function _initCommonData($to) {
        $this->_message = array(
                'to' => $to,
                'appName' => XN_Application::load()->name,
                'appTagline' => XG_MetatagHelper::appTagline(),
                'appDescription' => XG_MetatagHelper::appDescription());
    }

    /**
     *  Renders message.
     *
     *  @param      $to              string	 Recipient
     *  @param      $unsubscribeUrl  string  Where the recipient can turn off e-mails
     *  @return     struct{text_body,html_body}
     */
    protected function _renderMessage($to, $unsubscribeUrl) {
        $data = $this->_data;
        try {
            // unsubscribeUrl MUSTN'T be included into the cached message and must be updated every time
            $this->_data['unsubscribeUrl'] = $unsubscribeUrl;
            if (self::$allowCaching && $cached = $this->_getCachedMessage($to)) {
                return $cached;
            }
            $this->_initCommonData($to);
            $this->_initTemplateData($to);
            $layout = $this->_build();
            // The link may have been replaced by the caching logic
            $footer = array('unsubscribeUrl' => $this->_data['unsubscribeUrl'], 'reason' => $this->_data['reason'] ?? '');
            $message = array('text_body' => $layout->toText($footer), 'html_body' => $layout->toHtml($this->subject, $footer));
            return self::$allowCaching ? $this->_setCachedMessage($to, $message) : $message;
        } finally {
            $this->_data = $data;
        }
    }

    /**
     * Executes the message's template.
     *
     * @return XG_MessageLayout  the content of the message
     */
    protected function _build() {
        $__file = NF_APP_BASE . '/lib/XG_Message/' . $this->_template . '.php';
        if (! is_readable($__file)) { throw new Exception("Can't load template file $__file"); }
        extract($this->_data);      // Bring the variables defined in $this->_data into local scope
        $message = $this->_message; // Set up local variables that we want the templates to have access to
        $mail = new XG_MessageLayout();
        include $__file;            /* No XG_App::includeFile() -- need to preserve scope */
        return $mail;
    }

    /**
     * Send!
     *
     * @param $to string  screen name, e-mail address, or name of a member list followed by @lists
     * @param $options array  fromName (name of the member on whose behalf it is sent), replyTo (that member's address)
     * @return boolean  whether the message will be sent
     */
    protected function _sendProper($to, array $options = array()) {
        if (self::$testing) { $to = XN_Profile::current()->screenName; }
        $network = XN_Application::load()->name;
        $envelope = array(
                'subject' => trim(preg_replace('/\s+/u', ' ', (string) $this->subject)),
                'fromName' => empty($options['fromName']) ? $network : xg_text('X_VIA_Y', $options['fromName'], $network),
                'replyTo' => $options['replyTo'] ?? '',
                'priority' => $this->_priority);
        if (BlockedContactList::isAlias($to)) { return $this->_sendToList(mb_substr(trim($to), 0, -6), $envelope); }
        $sender = XN_Profile::current();
        if ($this->_isOptional && ! self::$testing && (BlockedContactList::isSenderBlocked($to, array($sender->screenName, $sender->email)) || ! $this->canSendMessage($to))) { return false; }
        $unsubscribeUrl = $this->_isOptional ? self::unsubscribeUrl($to, $sender->screenName, $this->_preference) : '';
        return self::_deliver($to, $envelope + $this->_renderMessage($to, $unsubscribeUrl), $unsubscribeUrl);
    }

    /** Returns the address of the page on which a recipient can turn off e-mails, and to which mail programs send one-click requests. */
    protected static function unsubscribeUrl($to, $sender, $kind) {
        return xg_absolute_url('/unsubscribe?code=' . BlockedContactList::createOptoutCode($to, $sender, $kind));
    }

    /** Hands a finished message to the mailer. */
    private static function _deliver($to, array $message, $unsubscribeUrl) {
        if (self::$storeInsteadOfSend) {
            self::$storedMessages[] = $message + array('to' => $to, 'headers' => array('From' => self::siteReturnAddress($message['fromName']), 'To' => self::formatEmailAddress($to), 'Reply-To' => $message['replyTo'], 'Subject' => $message['subject'], 'List-Unsubscribe' => $unsubscribeUrl));
            return true;
        }
        return Collective_Mailer::send(self::formatEmailAddress($to), $message['subject'], $message['text_body'], array(
                'html' => $message['html_body'],
                'fromName' => $message['fromName'],
                'replyTo' => $message['replyTo'],
                'unsubscribeUrl' => $unsubscribeUrl,
                'priority' => $message['priority']));
    }

    // Lists ----------------------------------------------------------------------------------------

    /**
     * Sends the message to the members of a list, except to the current user.
     *
     * @param $list string  the name of an XN_ProfileSet
     */
    private function _sendToList($list, array $envelope) {
        $message = $envelope + $this->_renderMessage($list . '@lists', self::UNSUBSCRIBE_LINK) + array('kind' => $this->_preference ?: $list . '@lists');
        if (self::$storeInsteadOfSend) { return self::_deliver($list . '@lists', $message, self::UNSUBSCRIBE_LINK); }
        if (! XN_ProfileSet::_membersAfter($list, '', 1)) { return false; }
        XG_App::includeFileOnce('/lib/XG_JobHelper.php');
        XG_JobHelper::create(array(array(array(__CLASS__, 'task_sendToList'), $list, '', $message)));
        return true;
    }

    /**
     * Sends a message to the next members of a list, and arranges for the rest. Called by an asynchronous job.
     *
     * Hosts limit both the length of a request and the number of e-mails per hour, so a list is served in
     * portions, and the next one waits until most of the earlier e-mails have left.
     *
     * @param $list string  the name of an XN_ProfileSet
     * @param $previous string  the last member who has been served
     * @param $message array  the result of _renderMessage() and the envelope
     */
    public static function task_sendToList($list, $previous, array $message) {
        if (Collective_Mailer::waiting(4) > self::LIST_QUEUE) {
            XG_JobHelper::create(array(array(array(__CLASS__, 'task_sendToList'), $list, $previous, $message)), '', 300);
            return;
        }
        $screenNames = XN_ProfileSet::_membersAfter($list, $previous, self::LIST_PORTION);
        // All or nothing, so that nobody gets the message twice if the job is interrupted and repeated
        Collective_Db::transaction(static function () use ($list, $screenNames, $message) {
            foreach ($screenNames as $screenName) { self::_sendToListMember($screenName, $message); }
            if (count($screenNames) === self::LIST_PORTION) {
                XG_JobHelper::create(array(array(array(__CLASS__, 'task_sendToList'), $list, end($screenNames), $message)));
            }
        });
    }

    private static function _sendToListMember($screenName, array $message) {
        $sender = XN_Profile::current();
        if ($screenName === $sender->screenName) { return; }
        $user = User::load($screenName);
        if (! $user || $user->my->emailNeverPref == 'Y' || ! User::isMember($screenName)) { return; }
        if (BlockedContactList::isSenderBlocked($screenName, array($sender->screenName, $sender->email))) { return; }
        $link = self::unsubscribeUrl($screenName, $sender->screenName, $message['kind']);
        $message['text_body'] = str_replace(self::UNSUBSCRIBE_LINK, $link, $message['text_body']);
        $message['html_body'] = str_replace(xnhtmlentities(self::UNSUBSCRIBE_LINK), xnhtmlentities($link), $message['html_body']);
        self::_deliver($screenName, $message, $link);
    }
}

/**
 * An in-memory cache to avoid making lots of queries when
 * the same message is sent to several people.
 */
class XG_MessageCacher {
    protected $cache = array();
    protected $stubs = array('url' => '<@invite_link@>', 'unsubscribeUrl' => '<@unsubscribe_link@>');
    protected $values = array();

    public function getMessage($from, array &$data) {
        $key = self::key($from, $data);
        // Replace some attributes with stubs
        foreach ($this->stubs as $name => $stub) {
            $this->values[$name] = $data[$name];
            $data[$name] = $stub;
        }
        return isset($this->cache[$key]) ? $this->_postProcessMessage($this->cache[$key]) : NULL;
    }

    public function setMessage($from, $message, array &$data) {
        $this->cache[self::key($from, $data)] = $message;
        return $this->_postProcessMessage($message);
    }

    /** $data['body'] is not the whole message body but a custom message specified by the user. [Jon Aquino 2008-06-19] */
    private static function key($from, array $data) {
        $about = $data['group'] ?? $data['event'] ?? null;
        return md5(implode("\0", array($data['subject'], $data['body'], $from, $data['share_url'] ?? '', $about ? $about->id : '')));
    }

    protected function _postProcessMessage($message) { # struct
        $stubs = array_values($this->stubs);
        $values = array_map('strval', array_values($this->values));
        return array(
                'text_body' => str_replace($stubs, $values, $message['text_body']),
                'html_body' => str_replace(array_map('xnhtmlentities', $stubs), array_map('xnhtmlentities', $values), $message['html_body']));
    }
}
XG_App::includeFileOnce('/lib/XG_Messages.php');
XG_App::includeFileOnce('/lib/XG_MessageHelper.php');

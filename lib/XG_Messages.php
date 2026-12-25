<?php
/**
 * Generic message
 */
class XG_Message_Generic extends XG_Message {
    public function send($to) {
        return $this->_sendProper($to);
    }
}

/**
 * A broadcast message comes from a network administrator
 */
class XG_Message_Broadcast extends XG_Message {
    protected $_template = 'broadcast';
    protected $_preference = 'emailSiteBroadcastPref';
    protected $_priority = 2;

    public function __construct($subject, $body, $fromProfile) {
        parent::__construct($subject, $body);
        $this->_data['fromProfile'] = $fromProfile;
        // Include network name in subject (BAZ-1716)
        $this->_data['subject'] = xg_text('ON_X_COLON', XN_Application::load()->name) . ' ' . $this->_data['subject'];
    }

    public function send($to) {
        return $this->_sendProper($to);
    }

}

/*
 * A group broadcast message comes from the logged in admin
 */
class XG_Message_Group_Broadcast extends XG_Message {
    protected $_template = 'group-broadcast';
    protected $_preference = 'emailGroupBroadcastPref';
    protected $_priority = 3;

    /**
     * @param $subject string
     * @param $body string - Message to be included in the email
     * @param $fromProfile XN_Profile - Profile of the sending user
     * @param $group XN_Content - Group object
     */
    public function __construct($subject, $body, $fromProfile, $group) {
        parent::__construct($subject, $body);
        $this->_data['fromProfile'] = $fromProfile;
        $this->_data['group'] = $group;
        $this->_data['groupUrl'] = W_Cache::getWidget('groups')->buildUrl('group', 'show', array('id' => $group->id));
        // Include network name in subject (BAZ-1716)
        $this->_data['subject'] = xg_text('ON_X_COLON', XN_Application::load()->name) . ' ' . $this->_data['subject'];
    }

    public function send($to) {
        return $this->_sendProper($to, array('fromName' => XG_UserHelper::getFullName($this->fromProfile)));
    }

}

/**
 * A message sent to selected attendees of an event
 */
class XG_Message_Event_Broadcast extends XG_Message {
    protected $_template = 'event-broadcast';
    protected $_preference = 'emailEventBroadcastPref';
    protected $_priority = 3;

    /**
     * @param $subject string
     * @param $body string - Message to be included in the email
     * @param $fromProfile XN_Profile - Profile of the sending user
     * @param $event XN_Content - Event object
     */
    public function __construct($subject, $body, $fromProfile, $event) {
        parent::__construct($subject, $body);
        $this->_data['fromProfile'] = $fromProfile;
        $this->_data['event'] = $event;
        $this->_data['eventUrl'] = W_Cache::getWidget('events')->buildUrl('event', 'show', array('id' => $event->id));
        // Include network name in subject (BAZ-1716)
        $this->_data['subject'] = xg_text('ON_X_COLON', XN_Application::load()->name) . ' ' . $this->_data['subject'];
        // TODO: The subject line, like all sentences, should be a single message;
        // otherwise it is hard to translate into some languages [Jon Aquino 2008-04-01]
    }

    public function send($to) {
        return $this->_sendProper($to, array('fromName' => XG_UserHelper::getFullName($this->fromProfile)));
    }

}

/**
 * A message that a member sends to people who may not be members themselves. Answers go to that member.
 */
abstract class XG_Message_From_Member extends XG_Message {
    protected $_priority = 4;

    protected static $cacher;

    /** Screen name of the member */
    protected $_from;

    protected function _getCachedMessage($to) {
        if (! self::$cacher) { self::$cacher = new XG_MessageCacher(); }
        return self::$cacher->getMessage($this->_template . ' ' . $this->_from, $this->_data);
    }

    protected function _setCachedMessage($to, $message) {
        return self::$cacher->setMessage($this->_template . ' ' . $this->_from, $message, $this->_data);
    }

    protected function _initTemplateData($to) {
        $this->_data = array_merge($this->_data, XG_MessageHelper::initAboutNetwork());
    }

    /**
     * @param $to string  e-mail address or screen name of the recipient
     * @param $from string  screen name of the sender
     */
    protected function _sendFrom($to, $from) {
        $profile = XG_Cache::profiles($from);
        $name = XG_UserHelper::getFullName($profile);
        $this->_from = $profile->screenName;
        $this->_data['fromProfile'] = $profile;
        return $this->_sendProper($to, array('fromName' => $name, 'replyTo' => Collective_Mailer::format($name, $profile->email)));
    }

    /**
     * Returns the plain text without sending it, for people who use their own mail program instead.
     */
    public function build() {
        $this->_initCommonData(null);
        $this->_data += array('fromProfile' => null);
        return $this->_build()->toText();
    }
}

/**
 * A message that is an invitation may have a URL in it
 */
class XG_Message_Invitation extends XG_Message_From_Member {
    protected $_template = 'invitation';

    /** How many members the invitation shows */
    const MEMBERS = 5;

    public function __construct($subject, $body = null, $url = null) {
        parent::__construct($subject, $body);
        if (isset($url)) {
            $this->_data['url'] = $url;
        }
    }

    protected function _initTemplateData($to) {
        parent::_initTemplateData($to);
        $this->_data['members'] = $this->_data['sparse'] ? array() : self::members($this->_from);
    }

    /** Returns the screen names of members to show: friends of the sender, then featured members, then any. */
    private static function members($screenName) {
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_UserHelper.php');
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_UserSort.php');
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_FriendListHelper.php');
        $sources = array(
                static fn () => Profiles_UserHelper::findFriendsOf($screenName, 0, self::MEMBERS)['friends'],
                static fn () => Profiles_UserHelper::getPromotedUsers(self::MEMBERS),
                static fn () => Profiles_UserSort::get('random')->findUsers(array(), 0, self::MEMBERS, true, new Profiles_FriendListHelper())['users']);
        $members = array();
        foreach ($sources as $source) {
            foreach ($source() as $user) { $members[$user->title] = true; }
            if (count($members) >= self::MEMBERS) { break; }
        }
        return array_map('strval', array_slice(array_keys($members), 0, self::MEMBERS));
    }

    public function summary() {
        return parent::summary() . "[$this->url]";
    }

    public function send($to, $from, $requested = false) {
        return $this->_sendFrom($to, $from);
    }
}

/**
 * A share-with-friends message is an invitation that may also reference
 * a content object
 */
class XG_Message_Invitation_Share extends XG_Message_From_Member {
    protected $_template = 'share';

    /**
     *  @param      $itemInfo	struct{share_url, share_title, share_thumb, share_type, share_raw_description, share_raw_type, share_content_author}
     */
    public function __construct($subject, $body = null, $itemInfo = null) {
        parent::__construct($subject, $body);
        $optional = array('share_title' => null, 'share_thumb' => null, 'share_raw_description' => null, 'share_raw_type' => null, 'share_content_author' => null, 'counters' => array());
        $this->_data = array('subject' => $this->subject, 'body' => $this->body, 'url' => $itemInfo['share_url']) + $itemInfo + $optional;
    }

    protected function _initTemplateData($to) {
        parent::_initTemplateData($to);
        if ($this->share_raw_type == 'user') {
            $this->_data['counters'] = XG_MessageHelper::getUserCounters($this->_data['share_content_author']);
        }
    }

    public function send($to, $from, $requested = false) {
        return $this->_sendFrom($to, $from);
    }
}

/**
 * An invitation to a group
 */
class XG_Message_Group_Invitation extends XG_Message_From_Member {
    /** Name of the template file */
    protected $_template = 'group-invitation';

    public function __construct($subject, $body = null, $url = null) {
        parent::__construct($subject, $body);
        if (isset($url)) {
            $this->_data['url'] = $url;
        }
    }

    protected function _initTemplateData($to) {
        parent::_initTemplateData($to);
        W_Cache::getWidget('groups')->includeFileOnce('/controllers/GroupController.php');
        $group = $this->_data['group'];
        $options = $group->id ? Groups_GroupController::getGroupDisplayOptions($group) : array(); // an example of the e-mail is about a group that does not exist
        $discussionCount = 0;
        if ($options['forum'] == 'yes') {
            $query = XN_Query::create('Content')
                    ->filter('owner')
                    ->filter('type', '=', 'Topic')
                    ->filter('my.xg_forum_deleted', '=', null)
                    ->filter('my.groupId', '=', $group->id)
                    ->end(1)
                    ->alwaysReturnTotalCount(true);
            $query->execute();
            $discussionCount = $query->getTotalCount();
        }
        $commentCount = $options['groups'] == 'yes' ? (int) $group->my->xg_groups_commentCount : 0;
        $this->_data['counters'] = array_filter(array(
                $group->my->memberCount > 1 ? xg_text('N_MEMBERS', $group->my->memberCount) : '',
                $discussionCount ? xg_text('N_DISCUSSIONS', $discussionCount) : '',
                $commentCount ? xg_text('N_COMMENTS_LC', $commentCount) : ''));
    }

    /**
     * Sends the email.
     *
     * @param $to string  e-mail address or screen name of the recipient
     * @param $from string  screen name of the sender
     * @param $group XN_Content|W_Content  the group
     */
    public function send($to, $from, $group) {
        $this->_data['group'] = $group;
        return $this->_sendFrom($to, $from);
    }
}

/**
 * An invitation to a event
 */
class XG_Message_Event_Invitation extends XG_Message_From_Member {
    /** Name of the template file */
    protected $_template = 'event-invitation';

    /**
     * Sends the email.
     *
     * @param $to string  e-mail address or screen name of the recipient
     * @param $from string  screen name of the sender
     * @param $event XN_Content|W_Content  the event
     */
    public function send($to, $from, $event) {
        W_Cache::getWidget('events')->includeFileOnce('/lib/helpers/Events_EventHelper.php');
        W_Cache::getWidget('events')->includeFileOnce('/lib/helpers/Events_TemplateHelper.php');
        $this->_data['event'] = $event;
        return $this->_sendFrom($to, $from);
    }
}

/**
 * A message to the owner and the administrators of the network.
 */
abstract class XG_Message_To_Administrators extends XG_Message {
    protected function _sendToAdministrators(array $options = array()) {
        // The owner is in the list returned by getAdministrators
        foreach ((array) XG_SecurityHelper::getAdministrators() as $administrator) {
            $this->_sendProper($administrator->contributorName, $options);
        }
    }

    /** Lets administrators answer somebody directly, whose address they may see anyway. */
    protected static function _replyTo($profile) {
        return array('replyTo' => $profile && $profile->isLoggedIn() ? Collective_Mailer::format(xg_username($profile), $profile->email) : '');
    }
}

/**
 * An invitation request message is a request for an invitation, it is not
 * a subclass of XG_Message_Invitation
 */
class XG_Message_Request_Invitation extends XG_Message_To_Administrators {
    protected $_template = 'request-invitation';

    public static function create($opts) {
         return new XG_Message_Request_Invitation($opts);
    }

    /**
     * @param $from XN_Profile|array  the person who would like to join, or that person's name and e-mail address
     */
    public function send($from) {
        $isProfile = $from instanceof XN_Profile;
        $this->_data['requester'] = $isProfile ? $from : null;
        $this->_data['fromName'] = $isProfile ? xg_username($from) : $from[0];
        $this->_data['inviteUrl'] = XG_AuthorizationHelper::signInUrl(W_Cache::getWidget('main')->buildUrl('membership', 'listRequested')); // BAZ-2418
        $this->_data['subject'] = xg_text('X_WOULD_LIKE_TO_JOIN_X', $this->fromName, XN_Application::load()->name);
        $this->_sendToAdministrators($isProfile ? self::_replyTo($from) : array('replyTo' => Collective_Mailer::format($from[0], (string) ($from[1] ?? ''))));
    }
}

/**
 * A request for an invitation to a group.
 */
class XG_Message_Request_Group_Invitation extends XG_Message {

    /** Name of the template file */
    protected $_template = 'request-group-invitation';

    /**
     * Constructs a group-invitation-request message object.
     *
     * @return XG_Message_Request_Group_Invitation  the message object
     */
    public static function create() {
         return new XG_Message_Request_Group_Invitation(NULL);
    }

    /**
     * Emails the group administrators to notify them of a person requesting an invitation.
     *
     * @param $group XN_Content|W_Content  the group
     * @param $name string  the person's name
     * @param $usernameOrEmailAddress string  the person's username or email address
     * @param $message string  optional message provided by the person requesting the invitation
     */
    public function send($group, $name, $usernameOrEmailAddress, $message) {
        $profile = XG_Cache::profiles($usernameOrEmailAddress);
        $this->_data['subject'] = xg_text('USER_HAS_REQUESTED_MEMBERSHIP_OF_GROUP_ON_X', $name, $group->title, XN_Application::load()->name);
        $this->_data['body'] = (string) $message;
        $this->_data['fromName'] = $name;
        $this->_data['requester'] = $profile;
        $this->_data['manageUrl'] = XG_GroupHelper::buildUrl('groups', 'user', 'editInvitationRequests', array('groupId' => $group->id));
        // The addresses of members stay private
        $options = array('fromName' => $name, 'replyTo' => $profile ? '' : Collective_Mailer::format($name, $usernameOrEmailAddress));
        // Keep it down to 20 to avoid possible timeouts [Jon Aquino 2007-04-26]
        foreach ($group->id ? Group::adminProfiles($group) : array(XN_Profile::current()) as $admin) { $this->_sendProper($admin->screenName, $options); }
    }
}

/**
 * A message to the owner from a banned user, presumably petitioning to be un-
 *   banned
 */
class XG_Message_From_Banned extends XG_Message_To_Administrators {
    protected $_template = 'from-banned';

    public static function create($opts) {
         return new XG_Message_From_Banned($opts);
    }

    public function send($from) {
        $this->_data['fromProfile'] = $from;
        $this->_data['unblockUrl'] = W_Cache::getWidget('main')->buildUrl('membership','listBanned');
        $this->_data['subject'] = xg_text('A_BANNED_MEMBER_HAS_SENT_YOU_A_MESSAGE_ON_X', XN_Application::load()->name);
        $this->_sendToAdministrators(self::_replyTo($from));
    }
}

/**
 * A message that is a notification always comes from a special address.
 */
class XG_Message_Notification extends XG_Message {
    /**
     * What are the events that cause notifications?
     */

    /** Activity on a content object */
    const EVENT_ACTIVITY = 'activity';
    /** Activity on a content object being followed */
    const EVENT_FOLLOW_ACTIVITY = 'follow-activity';
    /** New moderated object */
    const EVENT_MODERATION_NEW = 'moderate-new';
    /** Moderated object approved or rejected*/
    const EVENT_MODERATION_DECISION = 'moderate-decision';
    /** A new member has attempted to join and must be approved */
    const EVENT_MODERATION_MEMBER = 'moderate-member';
    /** Someone has joined and others should be notified */
    const EVENT_JOIN = 'join';
    /** A new user-to-user message has been sent */
    const EVENT_USER_MESSAGE = 'user-message';
    /** A new friend request has been sent */
    const EVENT_FRIEND_REQUEST = 'friend-request';
    /** A friend request has been accepted */
    const EVENT_FRIEND_ACCEPTED = 'friend-accepted';
    /** Someone has joined; welcome to the app */
    const EVENT_WELCOME = 'welcome';
    /** Someone has joined the group; welcome to the group */
    const EVENT_GROUP_WELCOME = 'group-welcome';
    /** Someone has had their pending membership accepted */
    const EVENT_PENDING_ACCEPTED = 'accepted';
    /** Notification that an OpenSocial application message has been sent */
    const EVENT_OSAPP_NOTIFICATION = 'osapp-notification';

    /**
     * What create() needs to know for each event:
     *
     *     EVENT_ACTIVITY: 'activity' => , // A description of the activity: There is a new comment on your photo 'Nice pants.'
     *             'content' => , // The content object on which there was activity
     *             'comment' => , // optional The Comment object, if its text may be shown
     *             'thumb' => , // optional URL to a thumbnail image to include in the message
     *             'type' => , // optional What type there was activity, to go in the sentence "There was new activity on a X of yours." If left out, the lowercased $content->type is used
     *             'url' => , // optional The target URL for the message; defaults to the content object's detail page
     *             'reason' => , // optional The reason why the message was sent: somebody commented on a photo you've added to The Group Name
     *     EVENT_FOLLOW_ACTIVITY: the same, and 'unfollowLink' => , // The URL that stops notifications about the object
     *     EVENT_MODERATION_NEW: 'content' => , // The content object that needs moderating
     *             'moderationUrl' => , // The URL where the moderation can happen
     *             'reason', 'thumb', 'type'
     *     EVENT_MODERATION_DECISION: 'content' => , // The content object that was moderated
     *             'thumb', 'type'
     *     EVENT_MODERATION_MEMBER: 'joiner' => , // the screen name or User object or XN_Profile object of the user that wants to join
     *     EVENT_JOIN: 'joiner' => , // the screen name or User object or XN_Profile object of the user that joined
     *     EVENT_USER_MESSAGE: 'profile' => , // the screen name or User object or XN_Profile object of the message sender
     *     EVENT_FRIEND_REQUEST: 'profile' => , // the screen name or User object or XN_Profile object of the friend requester
     *     EVENT_FRIEND_ACCEPTED: 'profile' => , // the screen name or User object or XN_Profile object of the friend request accepter
     *     EVENT_WELCOME: 'profile' => , // the screen name or User object or XN_Profile object of the person to welcome
     *     EVENT_GROUP_WELCOME: 'profile' => , 'group' => , // the screen name or User object or XN_Profile object of the person to welcome
     *     EVENT_PENDING_ACCEPTED: 'profile' => , // the screen name or User object or XN_Profile object of the user that was accepted
     *
     * "preference" is the attribute of the User object with which members choose whether they want it.
     */
    protected static $eventOpts = array(
            self::EVENT_ACTIVITY => array('must' => array('activity', 'content'), 'template' => 'notify-activity', 'preference' => 'emailActivityPref'),
            self::EVENT_FOLLOW_ACTIVITY => array('must' => array('activity', 'content', 'unfollowLink'), 'template' => 'notify-follow-activity'),
            self::EVENT_MODERATION_NEW => array('must' => array('content', 'moderationUrl'), 'template' => 'notify-moderate', 'preference' => 'emailApprovalPref'),
            self::EVENT_MODERATION_DECISION => array('must' => array('content'), 'template' => 'notify-moderate-decision', 'preference' => 'emailModeratedPref'),
            self::EVENT_MODERATION_MEMBER => array('must' => array('joiner'), 'template' => 'notify-moderate-member', 'preference' => 'emailApprovalPref'),
            self::EVENT_JOIN => array('must' => array('joiner'), 'template' => 'invitee-join', 'preference' => 'emailInviteeJoinPref'),
            self::EVENT_USER_MESSAGE => array('must' => array('profile'), 'template' => 'user-message', 'preference' => 'emailNewMessagePref', 'priority' => 6),
            self::EVENT_FRIEND_REQUEST => array('must' => array('profile'), 'template' => 'friend-request', 'preference' => 'emailFriendRequestPref'),
            self::EVENT_FRIEND_ACCEPTED => array('must' => array('profile'), 'template' => 'friend-accepted', 'preference' => 'emailFriendRequestPref'),
            self::EVENT_WELCOME => array('must' => array('profile'), 'template' => 'welcome', 'priority' => 8),
            self::EVENT_GROUP_WELCOME => array('must' => array('profile', 'group'), 'template' => 'group-welcome'),
            self::EVENT_PENDING_ACCEPTED => array('must' => array('profile'), 'template' => 'accepted', 'priority' => 8),
            self::EVENT_OSAPP_NOTIFICATION => array('must' => array('profile', 'osAppTitle', 'viewOSAppUrl'), 'template' => 'osapp-notification', 'preference' => 'emailViaApplicationsPref'));

    public function __construct($event, $opts) {
        parent::__construct($opts);
        $this->_data['event'] = $event;
        $this->_template = self::$eventOpts[$event]['template'];
        $this->_preference = self::$eventOpts[$event]['preference'] ?? '';
        // Comments have a setting of their own
        if ($event == self::EVENT_MODERATION_NEW && in_array(mb_strtolower((string) $this->type), array('comment', 'chatter'))) { $this->_preference = 'emailCommentApprovalPref'; }
        $this->_priority = self::$eventOpts[$event]['priority'] ?? $this->_priority;
    }

    public function summary() {
        return "[$this->event]" . parent::summary();
    }

    /**
     * Check notification-specific sending preferences
     */
    protected function canSendMessage($user) {
        // Don't send notifications if they have been turned off in the configuration
        return W_Cache::getWidget('main')->privateConfig['notifications'] != 'off' && parent::canSendMessage($user);
    }

    /**
     * Send the notification message to the specified user
     *
     * @param $user User|XN_Profile|string The user to potentially send the notification to.
     * @param $sendToAdmins boolean Send a copy to each administrator?
     */
    public function send($user, $sendToAdmins = FALSE) {
        if (is_string($user)) {
            $to = $user;
        } elseif ($user instanceof XN_Profile) {
            $to = $user->screenName;
        } else {
            $to = $user->contributorName ? $user->contributorName : $user->title; // if contributorName is empty, use title BAZ-8509 [Andrey 2008-07-22]
        }
        $options = array('fromName' => $this->_data['fromName'] ?? '');
        //  BAZ-732: Send copies to administrators if requested
        if ($sendToAdmins) {
            foreach ((array) XG_SecurityHelper::getAdministrators() as $admin) {
                if ($to == $admin->contributorName) { continue; }
                $this->_sendProper($admin->contributorName, $options);
            }
        }
        return $this->_sendProper($to, $options);
    }

    /**
     * Create a new XG_Message_Notification with standard subject and body depending
     * on the event type.
     *
     * @param $event string The event that the notification is for. Should be one of the
     *    XG_Message_Notification::EVENT_* constants.
     * @param $opts array An array of event-specific options and data to include in the message: see $eventOpts
     */
    public static function create($event, $opts) {
        // Make sure we know about the event
        if (! isset(self::$eventOpts[$event])) {
            throw new Exception("Unknown notification event: $event");
        }
        // Make sure all mandatory opts are present
        foreach (self::$eventOpts[$event]['must'] as $mandatory) {
            if (! isset($opts[$mandatory])) {
                throw new Exception("Event $event missing $mandatory, needs " . implode(',', self::$eventOpts[$event]['must']));
            }
        }
        $opts += array('subject' => null, 'type' => null, 'url' => null, 'thumb' => null, 'comment' => null);
        $opts['thumb'] = XG_Message::prepareThumbnailUrl($opts['thumb']);
        foreach (array('joiner', 'profile') as $person) {
            if (isset($opts[$person])) { $opts[$person] = self::profileFromAnySource($opts[$person]); }
        }
        $appName = XN_Application::load()->name;
        $userName = xg_username(XN_Profile::current());

        // Do any additional event-specific work
        switch ($event) {
            case self::EVENT_ACTIVITY:
                $opts['type'] = $opts['type'] ?? mb_strtolower($opts['content']->type);
                $opts['subject'] = $opts['subject'] ?? xg_text('USER_COMMENTED_ON_YOUR_OBJECT_ON_X', $userName, $opts['type'], $appName);
                $opts['url'] = $opts['url'] ?? xg_origin() . '/xn/detail/' . $opts['content']->id;
                break;
            case self::EVENT_FOLLOW_ACTIVITY:
                $opts['type'] = $opts['type'] ?? mb_strtolower($opts['content']->type);
                $opts['isReply'] = $opts['content']->type == 'Topic';
                if ($opts['subject'] === null) {
                    if ($opts['isReply']) {
                        $opts['subject'] = xg_text('USER_REPLIED_TO_A_DISCUSSION_ON_Y', $userName, $appName);
                    } elseif ($opts['content']->type == 'BlogPost') {
                        $opts['subject'] = xg_text('X_ADDED_A_COMMENT_TO_A_BLOG_POST_ON_Y', $userName, $appName);
                    } else {
                        $opts['subject'] = xg_text('USER_COMMENTED_ON_A_TYPE_ON_APPNAME', $userName, $opts['type'], $appName, $opts['content']->title ? $opts['content']->title : xg_text('UNTITLED'));
                    }
                }
                $opts['url'] = $opts['url'] ?? xg_origin() . '/xn/detail/' . $opts['content']->id;
                break;
            case self::EVENT_MODERATION_NEW:
                $opts['type'] = $opts['type'] ?? mb_strtolower($opts['content']->type);
                $opts['subject'] = xg_text('YOU_HAVE_A_NEW_X_TO_APPROVE_ON_Y', $opts['type'], $appName);
                break;
            case self::EVENT_MODERATION_DECISION:
                $opts['type'] = $opts['type'] ?? mb_strtolower($opts['content']->type);
                $opts['subject'] = xg_text('YOUR_X_ON_Y_HAS_BEEN_APPROVED', $opts['type'], $appName);
                break;
            case self::EVENT_MODERATION_MEMBER:
                $opts['subject'] = xg_text('YOU_HAVE_A_NEW_MEMBER_TO_APPROVE_ON_X', $appName);
                break;
            case self::EVENT_JOIN:
                $opts['subject'] = xg_text('X_IS_NOW_A_MEMBER_OF_Y', xg_username($opts['joiner']), $appName);
                break;
            case self::EVENT_USER_MESSAGE:
                // BAZ-1737: If the user has specified a subject, use it.
                if ((string) $opts['subject'] === '') { $opts['subject'] = xg_text('USER_HAS_SENT_YOU_A_MESSAGE_ON_X', xg_username($opts['profile']), $appName); }
                $opts['fromName'] = XG_UserHelper::getFullName($opts['profile']);
                break;
            case self::EVENT_FRIEND_REQUEST:
                $opts['subject'] = xg_text('X_HAS_ADDED_YOU_AS_A_FRIEND_ON_Y', xg_username($opts['profile']), $appName);
                $opts['fromName'] = XG_UserHelper::getFullName($opts['profile']);
                break;
            case self::EVENT_FRIEND_ACCEPTED:
                $opts['subject'] = xg_text('X_HAS_ACCEPTED_YOUR_FRIEND_REQUEST', xg_username($opts['profile']), $appName);
                break;
            case self::EVENT_WELCOME:
                $opts['subject'] = xg_text('WELCOME_TO_X', $appName);
                break;
            case self::EVENT_GROUP_WELCOME:
                $opts['subject'] = xg_text('WELCOME_TO_GROUP_X_ON_Y', $opts['group']->title, $appName);
                break;
            case self::EVENT_PENDING_ACCEPTED:
                $opts['subject'] = xg_text('YOUR_X_MEMBERSHIP_HAS_BEEN_APPROVED', $appName);
                break;
            case self::EVENT_OSAPP_NOTIFICATION:
                if ((string) $opts['subject'] === '') { $opts['subject'] = xg_text('MESSAGE_VIA_APPNAME', $opts['osAppTitle']); }
                break;
        }
        return new XG_Message_Notification($event, $opts);
    }

    /**
     * Find the XN_Profile object associated with $source
     *
     * @param $source mixed Can be a screen name, XN_Profile object, or XN_Content object
     * @return XN_Profile
     */
    protected static function profileFromAnySource($source) {
        if ($source instanceof XN_Profile) { return $source; }
        $screenName = $source instanceof XN_Content || $source instanceof W_Content ? $source->contributorName : (string) $source;
        $profile = XG_Cache::profiles($screenName);
        if (! $profile) { throw new Exception("Can't turn $screenName into an XN_Profile object"); }
        return $profile;
    }

}

/**
 * A message from a member to the administrators: what is wrong, or how they like the network.
 */
abstract class XG_Message_AdminWithCopy extends XG_Message_To_Administrators {
    protected $_preference = 'emailAdminMessagesPref';

    public function send($from) {
        if (! $this->_data['subject']) { $this->setDefaultSubject(); }
        $this->_data['sender'] = XN_Profile::current()->isLoggedIn() ? XN_Profile::current() : null;
        $this->_data['browser'] = mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 300);
        $email = (string) ($this->_data['email'] ?? '');
        $this->_sendToAdministrators($email === '' ? self::_replyTo(XN_Profile::current()) : array('replyTo' => $email));
    }

    abstract protected function setDefaultSubject();

    /** Returns the name of the current user, or "Somebody". */
    protected static function senderName() {
        return XN_Profile::current()->isLoggedIn() ? xg_username(XN_Profile::current()) : xg_text('SOMEBODY');
    }
}

/**
 * XG_Message_ReportThis is for the user-issue-report messages
 */
class XG_Message_ReportThis extends XG_Message_AdminWithCopy {
    protected $_template = 'report-this';
    protected $_priority = 7;

    /** @param $opts array  category, body, url (the page that the report is about), email (of a visitor who would like an answer) */
    public static function create($opts) {
        return new XG_Message_ReportThis($opts);
    }

    protected function setDefaultSubject() {
        $this->_data['subject'] = xg_text('X_REPORTED_AN_ISSUE_ON_Y', self::senderName(), XN_Application::load()->name);
    }
}

/**
 * XG_Message_Feedback is for general user feedback
 */
class XG_Message_Feedback extends XG_Message_AdminWithCopy {
    protected $_template = 'feedback';

    /** @param $opts array  heading, body, email (of a visitor who would like an answer) */
    public static function create($opts) {
        return new XG_Message_Feedback($opts);
    }

    protected function setDefaultSubject() {
        $this->_data['subject'] = xg_text('X_PROVIDED_FEEDBACK_ON_Y', self::senderName(), XN_Application::load()->name);
    }
}

 /**
 * Notification that a discussion has been started
 */
class XG_Message_New_Topic extends XG_Message {

    /** Name of the template file */
    protected $_template = 'new-topic';
    protected $_priority = 3;

    /**
     * Sends the email.
     *
     * @param $to string  e-mail address or screen name of the recipient
     * @param $topic XN_Content|W_Content  the Topic
     * @param $url string  the URL of the discussion
     * @param $unfollowUrl string  the URL of the page for stopping this notification
     */
    public function send($to, $topic, $url, $unfollowUrl) {
        $this->_data['subject'] = xg_text('X_STARTED_DISCUSSION_ON_APPNAME', XG_UserHelper::getFullName(XG_Cache::profiles($topic->contributorName)), XN_Application::load()->name);
        $this->_data['topic'] = $topic;
        $this->_data['url'] = $url;
        $this->_data['unfollowUrl'] = $unfollowUrl;
        return $this->_sendProper($to);
    }
}

 /**
 * Notification of new activity for a Group
 */
class XG_Message_New_Group_Activity extends XG_Message {

    /** Name of the template file */
    protected $_template = 'new-group-activity';
    protected $_priority = 3;

    /**
     * Sends the email.
     *
     * @param $to string  e-mail address or screen name of the recipient
     * @param $object XN_Content|W_Content  the new activity object (member, discussion topic, or comment wall comment)
     * @param $group XN_Content|W_Content the group object for the activity
     * @param $url string  the URL of the activity
     * @param $unfollowUrl string  the URL of the page for stopping this notification
     */
    public function send($to, $object, $group, $url, $unfollowUrl) {
        $sentences = array('Topic' => 'X_STARTED_DISCUSSION_IN_GROUP_ON_APPNAME', 'Comment' => 'X_LEFT_COMMENT_IN_GROUP_ON_APPNAME', 'GroupMembership' => 'X_JOINED_GROUP_ON_APPNAME');
        $this->_data['subject'] = xg_text($sentences[$object->type], XG_UserHelper::getFullName(XG_Cache::profiles($object->contributorName)), $group->title, XN_Application::load()->name);
        $this->_data['object'] = $object;
        $this->_data['group'] = $group;
        $this->_data['url'] = $url;
        $this->_data['unfollowUrl'] = $unfollowUrl;
        return $this->_sendProper($to);
    }
}

/**
 * Notification that the user has changed her email address.
 * Can be sent to either the user's old or new email addresses.
 */
class XG_Message_ChangedEmailAddress extends XG_Message {

    /** Name of the template file */
    protected $_template = 'changed-email-address';
    protected $_priority = 9;
    protected $_isOptional = false;

    /**
     * Sends the email.
     *
     * @param $to string  the old or the new e-mail address
     * @param $undoUrl string  for the old address: the page that changes it back
     */
    public function send($to, $undoUrl = null) {
        $this->_data['subject'] = xg_text('YOU_CHANGED_YOUR_EMAIL_ON_X', XN_Application::load()->name);
        $this->_data['undoUrl'] = $undoUrl;
        $this->_data['signInUrl'] = W_Cache::getWidget('main')->buildUrl('authorization', 'signIn');
        return $this->_sendProper($to);
    }
}

/**
 * A link for choosing a new password. XN_Profile::resetPassword() sends it, as only that function knows the link.
 */
class XG_Message_Reset_Password extends XG_Message {
    protected $_template = 'reset-password';

    /** @param $fullName string  the name of the member who has asked for it */
    public function __construct($fullName) {
        parent::__construct(array('subject' => xg_text('RESET_PASSWORD_EMAIL_SUBJECT'), 'fullName' => $fullName));
    }

    /** @return array  the e-mail as text and as HTML, with #{URL} in place of the link */
    public function templates() {
        $message = $this->_renderMessage(null, '');
        return array($message['text_body'], $message['html_body']);
    }
}

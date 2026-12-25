<?php

/**
 * Utility functions for working with messages sent to friends.
 * NOTE: A huge section of the code here is copied over to OpenSocial_MessageHelper.  We need to ensure that the two logics are in sync.
 */
class Index_MessageHelper {

    /** Name of the set of all friends in the FriendList. */
    const ALL_FRIENDS = 'ALL_FRIENDS';

    /** Whether to enable the query that counts the number of friends on the current network (BAZ-9000). */
    const NUMBER_OF_FRIENDS_ON_NETWORK_QUERY_ENABLED = TRUE;

    /** Whether to enable the query that counts the number of friends across all networks (BAZ-9000). */
    const NUMBER_OF_FRIENDS_ACROSS_NING_QUERY_ENABLED = TRUE;

    /** Number of seconds to cache the current user's friends on this network. */
    const FRIENDS_ON_NETWORK_CACHE_MAX_AGE = 1800;

    /**
     * Sends the message to the specified users
     *
     * @param $subject string  the subject line
     * @param $message string  the message text
     * @param $screenNamesAndEmailAddresses array  usernames and email addresses of the recipients
     * @param $destinationFolder string  recipient's folder to deliver the mail at - default is INBOX
     */
    public static function send($subject, $message, $screenNamesAndEmailAddresses, $destinationFolder = Profiles_MessageHelper::FOLDER_NAME_INBOX, $inReplyTo = null) {
        XG_Cache::profiles($screenNamesAndEmailAddresses); // Preload with a single query [Jon Aquino 2008-09-04]
        self::postToMessagingEndpoint($subject, $message, $screenNamesAndEmailAddresses, $destinationFolder, $inReplyTo);
        $notificationFailureCount = 0;
        foreach ($screenNamesAndEmailAddresses as $screenNameOrEmailAddress) {
            try {
                XG_App::includeFileOnce('/lib/XG_MessageHelper.php');
                self::sendNotification($subject, $message, $screenNameOrEmailAddress, XG_Message_Notification::EVENT_USER_MESSAGE);
            } catch (Exception $e) {
                $notificationFailureCount++;
            }
        }
        if ($notificationFailureCount == xg_count($screenNamesAndEmailAddresses)) { throw new Exception('Could not send notifications (359595798)'); }
    }

    /**
     * Sends the message to the specified users
     *
     * @param $subject string  the subject line
     * @param $message string  the message text
     * @param $screenNamesAndEmailAddresses array  usernames and email addresses of the recipients
     * @param $destinationFolder string  recipient's folder to deliver the mail at - default is INBOX
     */
    private static function postToMessagingEndpoint($subject, $message, $screenNamesAndEmailAddresses, $destinationFolder = Profiles_MessageHelper::FOLDER_NAME_INBOX, $inReplyTo = null) {
    	if (is_null($destinationFolder)) $destinationFolder = Profiles_MessageHelper::FOLDER_NAME_INBOX;
        $recipients = array();
        $displayNames = array();
        foreach ($screenNamesAndEmailAddresses as $screenNameOrEmailAddress) {
            $profile = XG_Cache::profiles($screenNameOrEmailAddress);
            $current = XN_Profile::current();
            // Blocked from sending messages?
            if (BlockedContactList::isSenderBlocked($profile ? $profile->screenName : $screenNameOrEmailAddress, array($current->screenName, $current->email)))
                continue;
            $recipients[] = $screenNameOrEmailAddress;
            $displayNames[$screenNameOrEmailAddress] = $profile ? XG_UserHelper::getFullName($profile) : $screenNameOrEmailAddress;
        }
        if (count($recipients) > 0) {  // if no recipients, then no need to post
            $message = XN_Message::create(array('recipients' => $recipients, 'displayNames' => $displayNames, 'subject' => $subject, 'body' => $message, 'destinationFolder' => $destinationFolder, 'inReplyTo' => $inReplyTo));
            $result = $message->save();
            if (is_array($result)) { throw new Exception(reset($result)); }
        }
    }

    /**
     * Sends an email to the recipient, notifying her that she has a new message.
     *
     * @param $subject string  the subject line
     * @param $message string  the message text
     * @param $screenNameOrEmailAddress string  username or email address of the recipient
     * @param $event string  the event type, e.g., XG_Message_Notification::EVENT_USER_MESSAGE
     */
    public static function sendNotification($subject, $message, $screenNameOrEmailAddress, $event) {
		XG_Browser::execInEmailContext(array(__CLASS__,'_sendNotification'), $subject, $message, $screenNameOrEmailAddress, $event);
    }

	// callback for sending notifications
	public static function _sendNotification ($subject, $message, $screenNameOrEmailAddress, $event) { # void
        XG_App::includeFileOnce('/lib/XG_Message.php');
        $message = XG_Message_Notification::create($event, array(
                'profile' => XN_Profile::current(),
                'subject' => $subject,
                'body' => W_Cache::getWidget('main')->privateConfig['noMessageInNotification'] ? null : $message));
        $message->send($screenNameOrEmailAddress);
    }


    /**
     * Returns how many friends the user has on this network, i.e., not across Ning.
     * Banned and pending members are excluded.
     *
     * @param $screenName string  the user's screen-name
     * @return integer  the friend count
     */
    public static function numberOfFriendsOnNetwork($screenName) {
        if (! XG_App::constant('Index_MessageHelper::NUMBER_OF_FRIENDS_ON_NETWORK_QUERY_ENABLED')) { return 0; }
        $friendData = self::instance()->friendsOnNetwork($screenName, 0, 1);
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_CachedCountHelper.php');
        if (! Profiles_CachedCountHelper::instance()->buildingCache) {
            Profiles_CachedCountHelper::instance()->put(Profiles_CachedCountHelper::NUMBER_OF_FRIENDS_ON_NETWORK, $screenName, $friendData['numFriends']);
        }
        return $friendData['numFriends'];
    }

    /**
     * Returns how many friends the user has from all Ning networks
     *
     * @param $screenName string  the user's screen-name
     * @return integer  the friend count
     */
    public static function numberOfFriendsAcrossNing($screenName) {
        if (! XG_App::constant('Index_MessageHelper::NUMBER_OF_FRIENDS_ACROSS_NING_QUERY_ENABLED')) { return 0; }
        $friendData = self::instance()->friendsAcrossNing($screenName, 0, 1);
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_CachedCountHelper.php');
        if (! Profiles_CachedCountHelper::instance()->buildingCache) {
            Profiles_CachedCountHelper::instance()->put(Profiles_CachedCountHelper::NUMBER_OF_FRIENDS_ACROSS_NING, $screenName, $friendData['numFriends']);
        }
        return $friendData['numFriends'];
    }

    /**
     * Returns the user's friends on this network, i.e., not across Ning.
     * Banned and pending members are excluded.
     *
     * @param $screenName string  the user's screen-name
     * @param $begin integer  inclusive start index
     * @param $end integer  exclusive end index
     * @return array  "profiles" and "numFriends"
     */
    public function friendsOnNetwork($screenName, $begin, $end) {
        $result = $this->friendsOnNetworkProper($screenName, $begin, $end);
        $profiles = XG_Cache::profiles($result['screenNames']);
        // Check isMember explicitly because cached results may be out of date for recently banned members (BAZ-9707) [Jon Aquino 2008-09-09]
        $numFriendsAdjustment = 0;
        foreach ($profiles as $screenName => $profile) {
            if (! User::isMember($profile)) {
                unset($profiles[$screenName]);
                --$numFriendsAdjustment;
            }
        }
        return array('profiles' => $profiles, 'numFriends' => $result['numFriends'] + $numFriendsAdjustment);
    }

    /**
     * Returns the user's friends on this network, i.e., not across Ning.
     * Banned and pending members are excluded.
     *
     * @param $screenName string  the user's screen-name
     * @param $begin integer  inclusive start index
     * @param $end integer  exclusive end index
     * @return array  "screenNames" and "numFriends"
     */
    protected function friendsOnNetworkProper($screenName, $begin, $end) {
        // Cache expensive friend queries (BAZ-9491) [Jon Aquino 2008-09-01]
        // Don't cache if $begin > 0. $begin can vary unpredictably depending on the position
        // of the scrollbar in FriendList.js [Jon Aquino 2008-09-01]
        if ($begin > 0) { return $this->friendsOnNetworkProperProper($screenName, $begin, $end); }
        XG_App::includeFileOnce('/lib/XG_CacheHelper.php');
        return XG_CacheHelper::instance()->get(
            "friends-on-network-$screenName-$begin-$end",
            array('friends-on-network', $this->friendsOnNetworkCacheLabel($screenName)),
            XG_App::constant('Index_MessageHelper::FRIENDS_ON_NETWORK_CACHE_MAX_AGE'),
            array($this, 'friendsOnNetworkProperProper'), array($screenName, $begin, $end));
    }

    /**
     * Returns the user's friends on this network, i.e., not across Ning.
     * Banned and pending members are excluded.
     *
     * @param $screenName string  the user's screen-name
     * @param $begin integer  inclusive start index
     * @param $end integer  exclusive end index
     * @return array  "screenNames" and "numFriends"
     */
    public function friendsOnNetworkProperProper($screenName, $begin, $end) {
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        if (XG_App::constant('Profiles_FriendHelper::BAZ_9810_LOGGING_ENABLED')) { error_log("BAZ-9810: Executing query for friends on the network (current user: " . XN_Profile::current()->screenName . ") ($screenName, $begin, $end)"); }
        XG_App::includeFileOnce('/lib/XG_LangHelper.php');
        // Set step size to 50 rather than 100, to avoid out-of-memory errors with large User objects [Jon Aquino 2007-12-31]
        $indexes = XG_LangHelper::indexes($begin, $end, 50);
        $users = array();
        $numFriends = 0;
        for ($i = 0; $i < xg_count($indexes) - 1; $i++) {
            $result = User::find(array('contributorName' => array('in', XN_Query::FRIENDS($screenName))), $indexes[$i], $indexes[$i+1], 'my->fullName', 'asc', false);
            $users = array_merge((array) $users, (array) $result['users']);
            $numFriends = $result['numUsers'];
        }
        return array('screenNames' => User::screenNames($users), 'numFriends' => $numFriends);
    }

    /**
     * Clears the cached data for the friends on this network.
     *
     * @param $screenName string  the user for whom to invalidate the data
     */
    public function invalidateFriendsOnNetworkCache($screenName) {
        XN_Cache::invalidate($this->friendsOnNetworkCacheLabel($screenName));
    }

    /**
     * Label for caches of the user's friends on this network
     *
     * @param $screenName string  the user's screen name
     */
    protected function friendsOnNetworkCacheLabel($screenName) {
        return 'friends-on-network-' . $screenName;
    }

    /**
     * Returns the user's friends across Ning.
     *
     * @param $screenName string  the user's screen-name
     * @param $begin integer  inclusive start index
     * @param $end integer  exclusive end index
     * @return array  "profiles" and "numFriends"
     */
    public function friendsAcrossNing($screenName, $begin, $end) {
        // Contact-query returns at most 100 at a time [Jon Aquino 2007-12-31]
        if ($end - $begin > 100) { throw new Exception('end - begin exceeds 100 (1523451174)'); }
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        if (XG_App::constant('Profiles_FriendHelper::BAZ_9810_LOGGING_ENABLED')) { error_log("BAZ-9810: Executing query for friends across all networks (current user: " . XN_Profile::current()->screenName . ") ($screenName, $begin, $end)"); }
        $query = XN_Query::create('Contact')
                ->filter('owner', '=', $screenName)
                ->filter('relationship', '=', 'friend')
                ->begin($begin)
                ->end($end)
                ->order('name', 'asc')
                ->alwaysReturnTotalCount(true);
        $contacts = $query->execute();
        return array('profiles' => XG_Cache::profiles($contacts), 'numFriends' => $query->getTotalCount());
    }

    /**
     * Filters out members who have opted out of messages, group invitations,
     * and Share This messages sent to All Friends.
     *
     * @param $screenNames array  screen names, which may include non-members
     * @return array  screen names without those of Users who have opted out
     */
    public function removeAllFriendsOptOuts($screenNames) {
        $optOutScreenNames = array();
        // Batches of 50, to avoid out-of-memory errors with large User objects  [Jon Aquino 2008-01-01]
        foreach (array_chunk((array) $screenNames, 50) as $screenNamesChunk) {
            foreach (User::loadMultiple($screenNamesChunk) as $user) {
                if (! self::acceptingMessagesSentToAllFriends($user)) {
                    $optOutScreenNames[$user->title] = $user->title;
                }
            }
        }
        $filteredScreenNames = array();
        foreach ($screenNames as $screenName) {
            if (! $optOutScreenNames[$screenName]) { $filteredScreenNames[] = $screenName; }
        }
        return $filteredScreenNames;
    }

    /**
     * Returns whether the User has not opted out of messages, group invitations, and
     * Share This messages sent to All Friends.
     *
     * @param $user XN_Content|W_Content  the User object to examine
     * @return boolean  whether the user is accepting messages sent to All Friends
     */
    protected static function acceptingMessagesSentToAllFriends($user) {
        return $user->my->emailAllFriendsPref ? $user->my->emailAllFriendsPref != 'N' : $user->my->emailNewMessagePref != 'N';
    }

    /** Singleton instance of this helper. */
    protected static $instance = NULL;

    /**
     * Returns the singleton instance of this helper.
     *
     * @return Index_MessageHelper  the singleton
     */
    public static function instance() {
        if (is_null(self::$instance)) { self::$instance = new Index_MessageHelper(); }
        return self::$instance;
    }

    /**
     * Creates a contact list from the given POST variables.
     *
     * @param $contactList string  JSON array of contacts, each an array with keys "name" and "emailAddress"
     * @return array  an array of contacts, each being an array with keys "name" and "emailAddress"
     */
    public function createContactList($post) {
        return (array) json_decode((string) $post['contactList'], true);
    }

}

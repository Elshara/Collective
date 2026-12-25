<?php

class Index_NotificationHelper {
    const SITE_BROADCAST_TYPE = 'site_broadcast';
    const SITE_BROADCAST_ALIAS_NAME = 'xg_site_broadcast';

    const CONTENT_FOLLOW_ALIAS_LABEL = 'xg_content_follow';
    const CONTENT_FOLLOW_ALIAS_PREFIX = 'xg_content_follow_';

    /**
     * The settings with which members choose what e-mails they get, as attributes of the User object.
     * For each: the value that means yes, the value that means no, and the older setting that counts as
     * long as the member has not saved this one.
     */
    const SETTINGS = array(
            'emailNewMessagePref' => array('Y', 'N', null),
            'emailGroupBroadcastPref' => array('Y', 'N', 'emailNewMessagePref'),
            'emailEventBroadcastPref' => array('Y', 'N', 'emailNewMessagePref'),
            'emailSiteBroadcastPref' => array('Y', 'N', 'emailNewMessagePref'),
            'emailAllFriendsPref' => array('Y', 'N', 'emailNewMessagePref'),
            'emailViaApplicationsPref' => array('Y', 'N', 'emailNewMessagePref'),
            'emailFriendRequestPref' => array('Y', 'N', null),
            'emailInviteeJoinPref' => array('Y', 'N', null),
            'emailApprovalPref' => array('Y', 'N', null),
            'emailCommentApprovalPref' => array('Y', 'N', 'emailApprovalPref'),
            'emailAdminMessagesPref' => array('Y', 'N', null),
            'emailModeratedPref' => array('each', 'none', null),
            'emailActivityPref' => array('activity', 'none', null));

    /**
     * Returns whether a member wants a kind of e-mail.
     *
     * @param $user XN_Content|W_Content  the User object
     * @param $setting string  one of the SETTINGS; anything else is always wanted
     * @return boolean  what the member has chosen
     */
    public static function isWanted($user, $setting) {
        if (! isset(self::SETTINGS[$setting])) { return true; }
        list($yes, $no, $older) = self::SETTINGS[$setting];
        $value = (string) $user->my->$setting;
        if ($value === '' && $older) { return self::isWanted($user, $older); }
        return $yes === 'Y' ? $value !== $no : $value === $yes;
    }

    /**
     * Stops one kind of e-mail for a member who has clicked on "Unsubscribe".
     *
     * @param $screenName string  the member
     * @param $kind string  one of the SETTINGS, or the name of a list followed by @lists
     * @return boolean  false if there is no such kind or member
     */
    public static function turnOff($screenName, $kind) {
        if (BlockedContactList::isAlias($kind)) {
            $set = XN_ProfileSet::load(mb_substr(trim($kind), 0, -6));
            return $set ? $set->removeMember($screenName) : false;
        }
        if (! isset(self::SETTINGS[$kind]) || ! $user = User::load($screenName)) { return false; }
        $user->my->$kind = self::SETTINGS[$kind][1];
        $user->save();
        self::updateLists($user, array($kind));
        return true;
    }

    /**
     * Adds a member to the lists of recipients or takes the member off, according to the member's settings.
     *
     * @param $user XN_Content|W_Content  the User object, after it has been saved
     * @param $changed array  the settings that have changed
     */
    public static function updateLists($user, array $changed) {
        $screenName = $user->title;
        if (in_array('emailSiteBroadcastPref', $changed) && $set = XN_ProfileSet::load(self::SITE_BROADCAST_ALIAS_NAME)) {
            if (self::isWanted($user, 'emailSiteBroadcastPref')) { $set->addMembers($screenName); }
            else { $set->removeMember($screenName); }
        }
        if (in_array('emailGroupBroadcastPref', $changed)) {
            W_Cache::getWidget('groups')->includeFileOnce('/lib/helpers/Groups_BroadcastHelper.php');
            if (self::isWanted($user, 'emailGroupBroadcastPref')) {
                foreach (GroupMembership::groupIds($user) as $groupId) {
                    if ($set = XN_ProfileSet::load(Groups_BroadcastHelper::profileSetId($groupId))) { $set->addMembers($screenName); }
                }
            } else {
                XN_ProfileSet::removeMemberByLabel($screenName, Groups_BroadcastHelper::GROUP_BROADCAST_LABEL);
            }
        }
        if (in_array('emailEventBroadcastPref', $changed)) {
            EventWidget::init();
            if (self::isWanted($user, 'emailEventBroadcastPref')) { Events_BroadcastHelper::allowBroadcasts($screenName); }
            else { XN_ProfileSet::removeMemberByLabel($screenName, Events_BroadcastHelper::EVENT_BROADCAST_LABEL); }
        }
    }

    /**
     * Can we send the specified type of message to this user?
     *
     * @param $type string
     * @param $user XN_Content (type User)
     */
    public static function canSendToUser($type, $user) {
        switch ($type) {
            case self::SITE_BROADCAST_TYPE:
                return self::isWanted($user, 'emailSiteBroadcastPref');
            default:
                throw new Exception("Unknown type $type");
        }
    }

    /**
     * Get the name of the notification alias for the specified content object
     *
     * @param $object XN_Content | W_Content
     */
    public static function contentNotificationAliasName($object) {
        $id = strtr($object->id, ':', '_');
        return self::CONTENT_FOLLOW_ALIAS_PREFIX . $id;
    }

    /**
     * Returns the Profile Set label for notifications associated with the given Group.
     *
     * @param $groupId string  the ID of the Group object
     * @return string  the label
     */
    public static function groupLabel($groupId) {
        return 'xg_group_' . strtr($groupId, ':', '_');
    }

    /**
     * Is the specified user subscribed to notifications for (i.e. following)
     *   the specified content object
     *
     * @param $object XN_Content | W_Content
     * @param $profile XN_Profile | string (Optional) default current user
     * @return boolean
     */
    public static function userIsFollowing($object, $profile = NULL) {
        if (isset($profile)) {
            if ($profile instanceof XN_Profile) {
                $screenName = $profile->screenName;
            } else {
                $screenName = $profile;
            }
        } else {
            $screenName = XN_Profile::current()->screenName;
        }
        return XN_ProfileSet::setContainsUser(
                self::contentNotificationAliasName($object), $screenName);
    }

    /**
     * Subscribe the specified user to notifications for (i.e. start following)
     *   the specified content object
     *
     * @param $object XN_Content | W_Content
     * @param $profile XN_Profile | string (Optional) default current user
     * @return boolean TRUE on success
     */
    public static function startFollowing($object, $profile = NULL) {
        if (isset($profile)) {
            if ($profile instanceof XN_Profile) {
                $screenName = $profile->screenName;
            } else {
                $screenName = $profile;
            }
        } else {
            $screenName = XN_Profile::current()->screenName;
        }
        $labels = array(self::CONTENT_FOLLOW_ALIAS_LABEL);
        if ($object->my->groupId) { $labels[] = self::groupLabel($object->my->groupId); }
        $set = XN_ProfileSet::loadOrCreate(self::contentNotificationAliasName($object), $labels);
        if ($set && $set->addMembers($screenName)) {
            $user = User::load($screenName);
            if (!mb_strlen($user->my->isFollowing) || $user->my->isFollowing != 'Y') {
                $user->my->isFollowing = 'Y';
                $user->save();
            }
            return TRUE;
        }
        return FALSE;
    }

    /**
     * Unsubscribe the specified user from notifications for (i.e. stop following)
     *   the specified content object
     *
     * @param $object XN_Content | W_Content
     * @param $profile XN_Profile | string (Optional) default current user
     * @return boolean TRUE on success
     */
    public static function stopFollowing($object, $profile = NULL) {
        if (isset($profile)) {
            if ($profile instanceof XN_Profile) {
                $screenName = $profile->screenName;
            } else {
                $screenName = $profile;
            }
        } else {
            $screenName = XN_Profile::current()->screenName;
        }

        $set = XN_ProfileSet::load(self::contentNotificationAliasName($object));
        if ($set) {
            return $set->removeMember($screenName);
        } else {
            return FALSE;
        }
    }

    /**
     * Remove the specified user from ALL content following notification lists
     *
     * @param $profile XN_Profile | string (Optional) default current user
     * @return boolean TRUE on success
     */
    public static function stopAllFollowing($profile = NULL) {
        if (isset($profile)) {
            if ($profile instanceof XN_Profile) {
                $screenName = $profile->screenName;
            } else {
                $screenName = $profile;
            }
        } else {
            $screenName = XN_Profile::current()->screenName;
        }

        return XN_ProfileSet::removeMemberByLabel($screenName,
                self::CONTENT_FOLLOW_ALIAS_LABEL);
    }
}

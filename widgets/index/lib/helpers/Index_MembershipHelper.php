<?php

/**
 * This class is for things that happen when someone joins a network
 */
class Index_MembershipHelper {

    /**
     * Turns down somebody's request to join the network, as if they had never signed up.
     *
     * @param $user W_Content  the person's User object
     */
    public static function onDecline($user) {
        $screenName = $user->title;
        XN_Content::delete(W_Content::unwrap($user));
        XN_Profile::_delete($screenName);
    }

    /**
     * Do whatever housekeeping is required when a new user attempts to join
     * the network. Saves the User object.
     *
     * @param $profile XN_Profile XN_Profile object of the about-to-join user
     * @param $user User User object of the about-to-join user
     * @param $invitation XN_Invitation  the invitation for the current user, if any
     */
    public static function onJoin($profile, $user, $invitation) {
        // no changes to user object allowed here until XN_Content reload issue is solved. [Andrey 2008-07-23]
        $address = User::generateProfileAddress($user); // this will reset all changed User attrs if User exists.

        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        /* If the network is set up for admins to approve members, mark this User object as 'pending' */
        // Generate profile address here rather than User::load. Otherwise this expensive function
        // may get called multiple times, only to have its results discarded.  [Jon Aquino 2007-09-18]
        if (XG_App::membersAreModerated()) {
            User::setStatus($user, 'pending');
		} else {
            User::setStatus($user, 'member'); // clear the "unfinished" status set inside User::loadOrCreate()
		}
        User::setProfileAddress($user, $address);
        // TODO: Pass groupToJoin in as a parameter rather than accessing it via $_GET  [Jon Aquino 2007-09-19]
        /* This does the right thing for regular or pending users */
        XG_JoinPromptHelper::joinGroupWithUrl($_GET['groupToJoin'], $profile->screenName);
        if ($invitation && $invitation->label !== Index_InvitationHelper::NETWORK_BULK_INVITATION) { $user->my->inviter = $invitation->inviter; }
        /* The save() should happen after setStatus() and after the potential group-joining */
        $user->save();
        if ($invitation) {
            Index_InvitationHelper::consume($invitation);
        } else {
            Index_InvitationHelper::deleteInvitations($profile->email, Index_InvitationHelper::NETWORK_INVITATION);
        }

        // Add the user to the USERS profile set
        // This happens even for pending members, since we need access to the
        // email address (BAZ-4606)
        try {
            XN_ProfileSet::addMembersToSets($profile->screenName, XN_ProfileSet::USERS);
        } catch (Exception $e) {
            error_log("Couldn't add {$profile->screenName} to USERS profile set: {$e->getMessage()}");
        }

        /* If member moderation is on, notify admins of a new pending member */
        if (XG_App::membersAreModerated()) {
            if (!$invitation || $invitation->label != Index_InvitationHelper::NETWORK_BULK_INVITATION) {
                try {
					XG_Browser::execInEmailContext(array(__CLASS__,'_sendNotification'),
						XG_Message_Notification::EVENT_MODERATION_MEMBER,
						array('joiner' => $profile),
						XN_Application::load()->ownerName, true);
                } catch (Exception $e) {
                      error_log($e->getMessage() . "\n" . $e->getTraceAsString());
                }
            }
        }
        /* Otherwise, complete the rest of the on-join actions */
        else {
            self::onAccept($profile, $user);
        }
    }

    public static function onAccept($profile, $user) {
        // Ignore exceptions (BAZ-1829) [Jon Aquino 2007-03-07]
        XG_App::includeFileOnce('/lib/XG_Message.php');
        /* Re-save the User object if this is a (formerly) pending member
         * being accepted. */
        if (User::isPending($user)) {
            User::setStatus($user, 'member');
            /* If there was a group you wanted to join when you first signed up,
             * join it now. */
            XG_JoinPromptHelper::joinGroupIfPending($profile->screenName);
            $user->save();
            try {
                /* Since you were just pending, you get the "accepted" message */
				XG_Browser::execInEmailContext(array(__CLASS__,'_sendNotification'),
					XG_Message_Notification::EVENT_PENDING_ACCEPTED,
					array('profile' => $profile),
					$profile->screenName);
            } catch (Exception $e) {
                error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            }
        }
        /* If you weren't just pending, you get the regular welcome message */
        else {
            try {
                // And send you your very own welcome message (BAZ-1591)
				XG_Browser::execInEmailContext(array(__CLASS__,'_sendNotification'),
					XG_Message_Notification::EVENT_WELCOME,
					array('profile' => $profile),
					$profile);
            } catch (Exception $e) {
                error_log($e->getMessage() . "\n" . $e->getTraceAsString());
            }
        }
        // Since you've just joined, notify them that's invited you (BAZ-1169)
        // This happens onAccept, not in onJoin -- the difference is relevant
        // when member moderation is on (BAZ-4332)
        try {
            if ($user->my->inviter) {
				XG_Browser::execInEmailContext(array(__CLASS__,'_sendNotification'),
					XG_Message_Notification::EVENT_JOIN,
					array('joiner' => $profile),
					$user->my->inviter);
			}
        } catch (Exception $e) {
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        }
        try {
            //generate activity log item for the new member join
            XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
            $activityLogItem = XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_CONNECTION, XG_ActivityHelper::SUBCATEGORY_PROFILE, $profile->screenName, array($user), NULL, NULL, NULL, NULL, false);
			if ($activityLogItem) {
				$memberNumber = $user->my->raw(XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'memberNumber'));
				$activityLogItem->my->set(XG_App::widgetAttributeName(W_Cache::getWidget('main'), 'memberNumber'), $memberNumber, XN_Attribute::NUMBER);
				$activityLogItem->save();
			}
        } catch (Exception $e) {
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        }
        try {
            //  If the site broadcast list exists add this user to it
            W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
            if ($set = XN_ProfileSet::load(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME)) {
                $set->addMembers($profile->screenName);
            }
        } catch (Exception $e) {
            error_log($e->getMessage() . "\n" . $e->getTraceAsString());
        }
    }

    /**
     * Returns what a member is allowed to do.
     *
     * @param $profile XN_Profile  the member
     * @return array  constant of XG_MembershipHelper, HTML for the column "Status"
     */
    public static function status($profile) {
        XG_App::includeFileOnce('/lib/XG_MembershipHelper.php');
        if (XG_SecurityHelper::userIsOwner($profile)) { return array(XG_MembershipHelper::OWNER, '<td><div class="creator">' . xg_html('NETWORK_CREATOR') . '</div></td>'); }
        if (XG_SecurityHelper::userIsAdmin($profile)) { return array(XG_MembershipHelper::ADMINISTRATOR, '<td><div class="admin">' . xg_html('NETWORK_ADMINISTRATOR') . '</div></td>'); }
        return array(XG_MembershipHelper::MEMBER, '<td><div class="member">' . xg_html('MEMBER') . '</div></td>');
    }

    /**
     * Returns the IDs of the entries that were checked in a table of members.
     *
     * @param $prefix string  what the names of the boxes start with, e.g., "user_"
     * @return array  the rest of the names
     */
    public static function checkedIds($prefix) {
        $ids = array();
        foreach (array_keys($_POST) as $name) {
            if (strncmp($name, $prefix, strlen($prefix)) === 0) { $ids[] = substr($name, strlen($prefix)); }
        }
        return $ids;
    }

    /**
     * Writes the profiles of all members to the output, as a table that spreadsheet programs can open.
     */
    public static function exportMembers() {
        $profilesWidget = W_Cache::getWidget('profiles');
        $profilesWidget->includeFileOnce('/lib/helpers/Profiles_ProfileQuestionHelper.php');
        $questions = Profiles_ProfileQuestionHelper::getQuestions($profilesWidget);
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF"); // tells spreadsheet programs that this is UTF-8
        $titles = array(xg_text('NAME'), xg_text('PAGE_ADDRESS'), xg_text('EMAIL_ADDRESS'), xg_text('GENDER'), xg_text('CITY_TOWN'), xg_text('COUNTRY'), xg_text('AGE'), xg_text('BIRTHDAY'), xg_text('DATE_JOINED'));
        foreach ($questions as $question) { $titles[] = $question['question_title']; }
        self::writeRow($output, $titles);
        for ($begin = 0; ; $begin += 100) {
            @set_time_limit(60);
            $members = User::find(array(), $begin, $begin + 100, 'createdDate', 'asc');
            $profiles = XG_Cache::profiles(User::screenNames($members['users']));
            foreach ($members['users'] as $user) {
                if (! ($profile = $profiles[$user->contributorName])) { continue; }
                $gender = mb_strtolower((string) XG_UserHelper::getGender($profile));
                $country = XG_UserHelper::getCountry($profile);
                $row = array(xg_username($profile), xg_absolute_url('/profile/' . User::profileAddress($user->contributorName)), $profile->email,
                        $gender === 'm' ? xg_text('MALE') : ($gender === 'f' ? xg_text('FEMALE') : ''), XG_UserHelper::getLocation($profile),
                        $country ? xg_text('COUNTRY_' . $country) : '', XG_UserHelper::getAge($profile), XG_UserHelper::getBirthdate($profile), xg_date('Y-m-d', $user->createdDate));
                foreach ($questions as $question) {
                    $answer = $user->my->{'xg_profiles_answer_q' . $question['questionCounter']};
                    $values = is_string($answer) && preg_match('/^a:\d+:/', $answer) ? @unserialize($answer, array('allowed_classes' => false)) : null;
                    $row[] = is_array($values) ? implode(', ', $values) : $answer;
                }
                self::writeRow($output, $row);
            }
            if (xg_count($members['users']) < 100) { break; }
        }
    }

    /** Writes a line of the table. Spreadsheet programs must not take what members have written for a formula. */
    private static function writeRow($output, array $values) {
        fputcsv($output, array_map(static function ($value) {
            return preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'$value" : (string) $value;
        }, $values), ',', '"', '');
    }

    //TODO There is now an awkward half-crossover between my->status and my->memberStatus.  Is there any way they can be combined?
    //TODO There's a third status field as well: xg_index_status, which may be 'blocked' or 'pending'. [Jon Aquino 2008-01-25]
    /**
     * Adds a my->memberStatus field to the first 50 Administrators (or Network Creator) that do not have one.
     * Designed to be called repeatedly until all have the attribute.
     *
     * @return  int Number of members still remaining who need a memberStatus field.
     */
    public static function addMemberStatus() {
        XG_App::includeFileOnce('/lib/XG_MembershipHelper.php');
        $max = 50;
        $ownerName = XN_Application::load()->ownerName;
        $query = XN_Query::create('Content')->filter('owner')->filter('type', '=', 'User')->begin(0)->end($max);
        $query->filter('my->memberStatus', '=', null);
        $query->filter(XN_Filter::any(XN_Filter('title', '=', $ownerName), XN_Filter('my->isAdmin', '=', 'Y')));
        $query->filter('my->xg_index_status', '<>', 'pending');
        $query->filter('my->xg_index_status', '<>', 'blocked');
        $query->filter('my->status', '<>', 'banned');
        if (defined('UNIT_TESTING')) { $query->filter('my->test', '=', 'Y'); }
        $query->alwaysReturnTotalCount(true);
        foreach ($query->execute() as $user) {
            if ($user->title == $ownerName) {
                $user->my->memberStatus = XG_MembershipHelper::OWNER;
            } else {
                $user->my->memberStatus = XG_MembershipHelper::ADMINISTRATOR;
            }
            $user->save();
        }
        return max(0, $query->getTotalCount() - $max);
    }

    /**
     * Create an XN_Job to add a memberStatus to administrator and network creator Users in the network.
     */
    public static function scheduleAddMemberStatus() {
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        // TODO: Use XG_SequencedjobController [Jon Aquino 2008-04-28]
        $job = XN_Job::create();
        $job->addTask(XN_Task::create(XG_SecurityHelper::addCsrfToken(W_Cache::getWidget('main')->buildUrl('membership', 'addMemberStatus')), array()));
        $result = $job->save();
        if (Index_InvitationHelper::isErrorArray($result)) { throw new Exception(Index_InvitationHelper::errorMessage(key($result))); }
    }

	// callback for sending notifications
	public static function _sendNotification($type, $createArgs/*, ... */) { # void
		XG_App::includeFileOnce('/lib/XG_Message.php');
		$msg = XG_Message_Notification::create($type, $createArgs);
		$args = func_get_args();
		array_shift($args);
		array_shift($args);
		call_user_func_array(array($msg,'send'),$args);
    }
}

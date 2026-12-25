<?php
W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_UserHelper.php');

class Profiles_ProfileController extends XG_BrowserAwareController {

    public function action_overridePrivacy($action) {
        // The page for frames checks the access code itself
        return $action == 'embeddable';
    }

    protected function _before() {
		W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_HtmlHelper.php');
	}

    /**
     * Displays and processes the form for the look of the member's profile page.
     *
     * Expected GET variables:
     *     saved - 1 after saving
     *
     * Expected POST variables:
     *     items, places, move - see XG_ArrangeHelper
     *     iteration - number of the arrangement that was shown
     */
    public function action_edit() {
        XG_SecurityHelper::redirectIfNotMember(null, true);
        $this->errors = array();
        if (XG_App::membersCanCustomizeLayout() && $_SERVER['REQUEST_METHOD'] == 'POST') {
            list($items, $places) = XG_ArrangeHelper::read();
            if (Profiles_LayoutHelper::save($this->_user->screenName, $items, $places, (int) $_POST['iteration'])) {
                return $this->redirectTo($this->_buildUrl('profile', 'edit', array('saved' => 1)) . ($_POST['move'] ? '#layout' : ''));
            }
            $this->errors[] = xg_html('LAYOUT_CHANGED_MEANWHILE');
        }
        $this->isSaved = $_GET['saved'] && ! $this->errors;
        if (XG_App::membersCanCustomizeLayout()) {
            $this->boxes = Profiles_LayoutHelper::boxes($this->_user->screenName);
            $this->iteration = Profiles_LayoutHelper::iteration($this->_user->screenName);
        }
    }


    /**
     * Ends the friendship with a person.
     *
     * Expected GET variables:
     *     user - screen name of the person
     */
    public function action_unfriend() {
        $screenName = $this->otherPerson();
        // see if we have any activity log items that need removing
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_ActivityLogHelper.php');
        // TODO: Fix removeFriendActivityLog to work with activity log items showing multiple friends [Jon Aquino 2008-08-07]
        Profiles_ActivityLogHelper::removeFriendActivityLog(array($screenName, XN_Profile::current()->screenName));
        Profiles_FriendHelper::instance()->setContactStatus($screenName, XN_Profile::NOT_FRIEND, XN_Profile::FRIEND);
        $this->status = 1;
    }

    /**
     * Stops messages and invitations of a person from reaching the current user.
     *
     * Expected GET variables:
     *     user - screen name of the person
     */
    public function action_blockMessage() {
        Profiles_FriendHelper::blockMessages($this->otherPerson());
        $this->status = 1;
    }

    /**
     * Lets messages and invitations of a person reach the current user again.
     *
     * Expected GET variables:
     *     user - screen name of the person
     */
    public function action_unblockMessage() {
        Profiles_FriendHelper::unblockMessages($this->otherPerson());
        $this->status = 1;
    }

    /** Returns the screen name of the person whose relation to the current user a request is to change. */
    private function otherPerson() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1207708124)'); }
        XG_SecurityHelper::redirectIfNotMember();
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
        return XN_Profile::load($_GET['user'])->screenName;
    }

    /** @see XG_HttpHelper::isMyPage */
    public function action_show() {
        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        XG_App::includeFileOnce('/lib/XG_Layout.php');
        XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');

        // if the user is not signed in and is checking a message, throw them straight to the sign in; BAZ-4935
        if (mb_strpos(XG_HttpHelper::currentUrl(), 'xgp=') !== false) {
            XG_SecurityHelper::redirectToSignInPageIfSignedOut(XG_HttpHelper::currentUrl());
        }

        $this->_widget->includeFileOnce('/lib/helpers/Profiles_PrivacyHelper.php');

        if (! mb_strlen($_GET['screenName']) && ! mb_strlen($_GET['id'])) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }
        $this->user = mb_strlen($_GET['screenName']) ? User::load($_GET['screenName']) : User::loadByProfileAddress($_GET['id']);
        if (! ($this->user && User::isMember($this->user))) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }
        $this->app = XN_Application::load();

        $this->enabledModules = XG_ModuleHelper::getEnabledModules();
        $this->disabledModules = XG_ModuleHelper::getDisabledModules();

        $layoutOpts = array();
        $layoutOpts['viewAsOther'] = (isset($_GET['viewAsOther']) && $_GET['viewAsOther']);

        $this->xgLayout = XG_Layout::load($this->user->title, 'profiles', $layoutOpts);
        //  Use the contents of the 'layout' element within the document
        $this->layout = $this->xgLayout->getLayout()->documentElement;
        $this->layoutName = $this->xgLayout->getName();
        $this->layoutType = $this->xgLayout->getType();
        $this->isMemberProfilePage = XG_LayoutEditHelper::viewingOwnProfilePage($this->xgLayout);
        $this->isProfilePage = true;
        $this->userIsOwner = ($layoutOpts['viewAsOther'] === false) && ($this->_user->screenName == $this->user->contributorName);
        $this->pageOwner = $this->user;
        $profile = XG_Cache::profiles($this->user->contributorName);
        $this->metaDescription = xg_text('XS_PAGE_ON_Y', xg_username($profile), $this->app->name);

        if ($this->_user->isLoggedIn() && XG_Cache::lock('profile-page-update-' . $profile->screenName)) {
            //  Check for any programmatic updates to be performed on this layout (BAZ-2659)
            $this->xgLayout->checkForUpdate();
        }
    }

    public function action_show_iphone() {
        // if the user is not signed in and is checking a message, throw them straight to the sign in; BAZ-4935
        if (mb_strpos(XG_HttpHelper::currentUrl(), 'xgp=') !== false) {
            XG_SecurityHelper::redirectToSignInPageIfSignedOut(XG_HttpHelper::currentUrl());
        }
        if (! mb_strlen($_GET['screenName']) && ! mb_strlen($_GET['id'])) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }
        $this->user = mb_strlen($_GET['screenName']) ? User::load($_GET['screenName']) : User::loadByProfileAddress($_GET['id']);
        if (! ($this->user && User::isMember($this->user))) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }

        $this->userIsOwner = $this->_user->screenName == $this->user->contributorName;

        $this->_widget->includeFileOnce('/lib/helpers/Profiles_UserHelper.php');
        list($this->userAgeSex, $this->userLocation) = Profiles_UserHelper::getPrivateUserInfo($this->user);

        if (!$this->userIsOwner && $this->_user->isLoggedIn()) {
            $this->_widget->includeFileOnce('/lib/helpers/Profiles_FriendHelper.php');
            $status = Profiles_FriendHelper::instance()->getContactStatus($this->user->title);

            if ($status == XN_Profile::FRIEND || XG_SecurityHelper::userIsAdmin()) {
                $this->sendMessageUrl = $this->_buildUrl('message', 'new', array('screenName' => $this->user->title));
            }
            if ($status == XN_Profile::FRIEND) {
                $this->removeFriendUrl = $this->_buildUrl('profile','unfriend', array('user' => $this->user->title));
            } else if ($status == XN_Profile::FRIEND_PENDING) {
				$this->friendRequestSent = true;
			} else if ($status != XN_Profile::BLOCK) {
                $this->addFriendUrl = $this->_buildUrl('friendrequest','create', array('screenName' => $this->user->title));
            }
		}
    }

    /**
     * Display a pending user's profile to an admin to allow the admin to
     * accept, decline, or ban the user
     */
    public function action_showPending() {
        /* Make sure the currently logged in user is a network admin */
        XG_App::includeFileOnce('/lib/XG_SecurityHelper.php');
        XG_SecurityHelper::redirectIfNotAdmin();

        /* Make sure a user is provided */
        if (! (isset($_GET['id']) && mb_strlen($_GET['id']))) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }

        /* And make sure that user's really pending */
        $this->user = User::load($_GET['id']);
        if (! ($this->user && User::isPending($this->user))) {
            $mainWidget = W_Cache::getWidget('main');
            $mainWidget->dispatch('error','404');
            exit();
        }

        /* The list-pending-members page may have passed over a page number */
        $this->page = isset($_GET['page']) ? max(1,intval($_GET['page'])) : 1;

        $this->listPendingUrl = W_Cache::getWidget('main')->buildUrl('membership','listPending',array('page' => $this->page));

        /* Load the profile for the pending user */
        $this->profile = XG_Cache::profiles($this->user->contributorName);

        /* Load the profile questions for the pending user */
        $this->answers = Profiles_ProfileQuestionFormHelper::read($this->user, true);
    }

    public function action_settings() {
        $this->forwardTo('privacySettings');
    }

    public function action_clearFollowList() {
        XG_SecurityHelper::redirectIfNotMember();
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { $this->redirectTo('emailSettings', 'profile'); return; }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        Index_NotificationHelper::stopAllFollowing();
        $this->redirectTo('emailSettings', 'profile', array('cleared' => true));
    }

    public function action_privacySettings() {
        XG_SecurityHelper::redirectIfNotMember(null, true);
        $this->moderationAttributeName = XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'moderateBlogComments');
        $this->commentWallModerationAttributeName = XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'moderateChatters');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Make sure the submitted data is sane
            $this->errors = array();
            $errorCatalog = array('defaultVisibility' => xg_html('PICK_VALID_DEFAULT_VISIBILITY'),
                            'addCommentPermission' => xg_html('PICK_VALID_WHO_CAN_COMMENT'),
                            $this->moderationAttributeName => xg_html('PICK_VALID_BLOG_COMMENT_MODERATION'),
                            $this->commentWallModerationAttributeName => xg_html('PICK_VALID_COMMENTWALL_COMMENT_MODERATION'),
                            );

            foreach (array('defaultVisibility','addCommentPermission') as $f) {
                if (isset($_POST[$f]) && (! in_array($_POST[$f], array('all','friends','me')))) {
                    $this->errors[$f] = $errorCatalog[$f];
                }
            }
            if (isset($_POST[$this->moderationAttributeName]) && (! in_array($_POST[$this->moderationAttributeName], array('Y','N')))) {
                    $this->errors[$this->moderationAttributeName] = $errorCatalog[$this->moderationAttributeName];
            }
            if (isset($_POST[$this->commentWallModerationAttributeName]) && (! in_array($_POST[$this->commentWallModerationAttributeName], array('Y','N')))) {
                    $this->errors[$this->commentWallModerationAttributeName] = $errorCatalog[$this->commentWallModerationAttributeName];
            }

            if (xg_count($this->errors) == 0) {
                $this->forwardTo('privacySettingsSave', 'profile', array(true));
                return;
            }
        }
        $user = User::load($this->_user);
        foreach (array('defaultVisibility','addCommentPermission','blogPingPermission', 'viewEventsPermission',
                $this->moderationAttributeName, $this->commentWallModerationAttributeName) as $f){
            $defaults[$f] = $user->my->{$f};
        }
        if (!$defaults['viewEventsPermission']) {
            $defaults['viewEventsPermission'] = 'all';
        }
        foreach (array('activityNewContent', 'activityNewComment', 'activityProfileUpdate','activityEvents','activityFriendships') as $f) {
            $defaults[$f] = ($user->my->{$f} != 'N')?'Y':'N';
        }
        $this->form = new XNC_Form($defaults);
        $this->app = XN_Application::load();
        $this->displaySavedNotification = $_GET['saved'] && xg_count($this->errors) == 0;
    }

    public function action_emailSettings() {
        XG_SecurityHelper::redirectIfNotMember(null, true);
        $this->moderationAttributeName = XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'moderateBlogComments');

        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            // Make sure the submitted data is sane
            $this->errors = array();
            $errorCatalog = array(
                            'emailActivityPref' => xg_html('PICK_VALID_ACTIVITY_NOTIFICATION'),
                            'emailModeratedPref' => xg_html('PICK_VALID_MODERATION_NOTIFICATION'),
                            'emailApprovalPref' => xg_html('PICK_VALID_APPROVAL_NOTIFICATION'),
                            'emailInviteeJoinPref' => xg_html('PICK_VALID_INVITEE_NOTIFICATION'),
                            'emailNeverPref' => xg_html('PICK_VALID_NEVER_NOTIFICATION'),
                            'emailAllFriendsPref' => xg_html('PICK_VALID_ALL_FRIENDS_NOTIFICATION'),
                            'emailViaApplicationsPref' => xg_html('PICK_VALID_VIA_APPLICATIONS_NOTIFICATION'),
                            'emailFriendRequestPref' => xg_html('PICK_VALID_FRIEND_REQUEST_NOTIFICATION'),
                            'emailNewMessagePref' => xg_html('PICK_VALID_NEW_MESSAGE_NOTIFICATION'),
                            'emailAdminMessagesPref' => xg_html('PICK_VALID_ADMIN_MESSAGES_NOTIFICATION')
                            );

            if (isset($_POST['emailActivityPref']) && (! in_array($_POST['emailActivityPref'], array('activity','')))) {
                $this->errors['emailActivityPref'] = $errorCatalog['emailActivityPref'];
                $this->errors['emailPref'] = true;
            }
            if (isset($_POST['emailModeratedPref']) && (! in_array($_POST['emailModeratedPref'], array('each','')))) {
                $this->errors['emailModeratedPref'] = $errorCatalog['emailModeratedPref'];
                $this->errors['emailPref'] = true;
            }
            // TODO: Carefully remove duplicate arrays [Jon Aquino 2008-01-01]
            foreach (array('emailApprovalPref','emailInviteeJoinPref','emailNeverPref','emailAllFriendsPref','emailViaApplicationsPref',
                    'emailFriendRequestPref','emailNewMessagePref', 'emailSiteBroadcastPref', 'emailGroupBroadcastPref',
                    'emailEventBroadcastPref', 'emailAdminMessagesPref') as $pref) {
                if (isset($_POST[$pref]) && (! in_array($_POST[$pref], array('Y','')))) {
                    $this->errors[$pref] = $errorCatalog[$pref];
                    $this->errors['emailPref'] = true;
                }
            }

            if (xg_count($this->errors) == 0) {
                $this->forwardTo('emailSettingsSave', 'profile', array(true));
                return;
            }
        }

        if ($_GET['saved']) {
            $this->successMessage = xg_html('PROFILE_SAVED_GO', 'href="' . xnhtmlentities($this->_buildUrl('index','index')) . '"');
        } else if ($_GET['cleared']) {
            $this->successMessage = xg_html('YOUR_FOLLOW_LIST_HAS_BEEN_CLEARED_GO', 'href="' . xnhtmlentities($this->_buildUrl('index','index')) . '"');
        }

        $user = User::load($this->_user);
        $wantsNothing = $user->my->emailNeverPref == 'Y';
        $defaults = array('emailNeverPref' => $wantsNothing ? 'Y' : 'N');
        foreach (Index_NotificationHelper::SETTINGS as $name => $values) {
            $defaults[$name] = $values[$wantsNothing || ! Index_NotificationHelper::isWanted($user, $name) ? 1 : 0];
        }
        $defaults['autoFollowOnReplyPref'] = $wantsNothing || $user->my->autoFollowOnReplyPref === 'N' ? 'N' : 'Y';

        $this->form = new XNC_Form($defaults);

        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        $this->enabledModules = XG_ModuleHelper::getEnabledModules();
    }

    public function action_privacySettingsSave($fromSettings = false) {
        XG_SecurityHelper::redirectIfNotMember();
        if (! $fromSettings) {
            $this->redirectTo('privacySettings');
            return;
        }
        $this->moderationAttributeName = XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'moderateBlogComments');
        $this->commentWallModerationAttributeName = XG_App::widgetAttributeName(W_Cache::getWidget('profiles'), 'moderateChatters');
        $user = User::load($this->_user);
        $people = array('all', 'friends', 'me');
        $choices = array('defaultVisibility' => $people, 'addCommentPermission' => $people, $this->moderationAttributeName => array('Y', 'N'), $this->commentWallModerationAttributeName => array('Y', 'N'));
        foreach ($choices as $name => $values) {
            if (in_array($_POST[$name], $values, true)) { $user->my->{$name} = $_POST[$name]; }
        }
        foreach (array('activityNewContent','activityNewComment','activityProfileUpdate','blogPingPermission','activityFriendships') as $name) {
            $user->my->{$name} = $_POST[$name] ? 'Y' : 'N';
        }

        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        $enabledModules = XG_ModuleHelper::getEnabledModules();
        if ($enabledModules['events']) {
            if (in_array($_POST['viewEventsPermission'], $people, true)) { $user->my->viewEventsPermission = $_POST['viewEventsPermission']; }
            $user->my->activityEvents = $_POST['activityEvents'] ? 'Y' : 'N';
        }

        $user->save();

        // Invalidate pages (such as the blog post detail page) that depend on user settings

        $this->redirectTo('privacySettings', 'profile', array('saved' => 1));
    }

    public function action_emailSettingsSave($fromSettings = false) {
        XG_SecurityHelper::redirectIfNotMember();
        if (! $fromSettings) {
            $this->redirectTo('emailSettings');
            return;
        }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        $user = User::load($this->_user);

        $before = array();
        foreach (Index_NotificationHelper::SETTINGS as $setting => $values) { $before[$setting] = Index_NotificationHelper::isWanted($user, $setting); }

        foreach (array('emailActivityPref','emailModeratedPref') as $f) {
            $user->my->{$f} = (isset($_POST[$f]) && mb_strlen($_POST[$f])) ? $_POST[$f] : 'none';
        }

        // Use the preference if it is defined, default is N
        foreach (array('emailApprovalPref','emailInviteeJoinPref','emailNeverPref',
                'emailFriendRequestPref','emailNewMessagePref', 'emailAllFriendsPref',
                'emailSiteBroadcastPref', 'emailCommentApprovalPref',
                'emailGroupBroadcastPref', 'emailEventBroadcastPref', 'autoFollowOnReplyPref',
                'emailAdminMessagesPref') as $f) {
            $user->my->{$f} = (isset($_POST[$f]) && mb_strlen($_POST[$f])) ? $_POST[$f] : 'N';
        }

        // Use the preference if it is defined, default is Y
        foreach (array('emailViaApplicationsPref') as $f) {
            $user->my->{$f} = (isset($_POST[$f]) && mb_strlen($_POST[$f])) ? $_POST[$f] : 'Y';
        }
        
        $user->save();

        $changed = array();
        foreach ($before as $setting => $wasWanted) {
            if ($wasWanted !== Index_NotificationHelper::isWanted($user, $setting)) { $changed[] = $setting; }
        }
        Index_NotificationHelper::updateLists($user, $changed);

        if ($_POST['emailNeverPref'] == 'Y') { Index_NotificationHelper::stopAllFollowing(); }

        // Invalidate pages (such as the blog post detail page) that depend on user settings

        $this->redirectTo('emailSettings', 'profile', array('saved' => 1));
    }

    public function action_setPageTitle() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1423087715)'); }
        XG_SecurityHelper::redirectIfNotMember();
        $user = User::load($this->_user);
        $user->my->{XG_App::widgetAttributeName($this->_widget, 'pageTitle')} = mb_substr(trim($_POST['value']), 0, 200);
        $user->save();
        $this->saved = true;
    }

    /**
     * Shows a member's badge inside a frame, on this network or on another website.
     *
     * Expected GET parameters:
     *     username - screen name of the member
     *     customText - optional replacement for the "I'm a member of" text
     *     x - access code, for networks that are not public
     *     and settings for a preview: see XG_EmbeddableHelper::startPage() and memberBadge()
     */
    public function action_embeddable() {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        $this->options = $_GET;
        $this->screenName = XG_EmbeddableHelper::isAllowed($_GET) && User::isMember((string) $_GET['username']) ? $_GET['username'] : null;
    }

    /**
     * Displays the fields for answering the questions of the network. Called by the Create Profile and Edit Profile pages.
     *
     * @param $errors array  HTML error messages by field name
     */
    public function action_profileQuestionForm($errors = array()) {
        $this->errors = (array) $errors;
        $this->questions = Profiles_ProfileQuestionHelper::getQuestions(W_Cache::getWidget('profiles'));
        $this->form = new XNC_Form(Profiles_ProfileQuestionFormHelper::fieldValues(User::loadOrRetrieveIfLoaded($this->_user)));
    }

    /**
     * Reset the theme and layout of the current user's profile page to the network's default.
     */
    public function action_resetProfilePage() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_App::includeFileOnce('/lib/XG_SecurityHelper.php');
        XG_SecurityHelper::redirectToSignInPageIfSignedOut();
        $user = User::load($this->_user);
        // Reset theme
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        Index_AppearanceHelper::removeByUser($user);
        // Reset layout
        $currentLayout = XG_Layout::load($user->title, 'profiles');
        XG_App::includeFileOnce('/lib/XG_LayoutEditHelper.php');
        XG_LayoutEditHelper::determineNewLayout($currentLayout, "{}");
        // Redirect to profile page
        XG_App::includeFileOnce('/lib/XG_HttpHelper.php');
        $url = XG_HttpHelper::profileUrl($this->_user->screenName);
        header("Location: $url");
        exit;
    }

}

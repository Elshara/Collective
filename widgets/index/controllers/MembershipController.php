<?php

class Index_MembershipController extends W_Controller {

    protected static $profileQuestionTypes;
    protected static $nonregVisibilityChoices;

    public function __construct(W_BaseWidget $widget) {
        parent::__construct($widget);
        self::$profileQuestionTypes = array(
                'text' => xg_text('ONE_LINE_ANSWER'),
                'textarea' => xg_text('LONGER_ANSWER'),
                'select' => xg_text('MULTIPLE_CHOICE'),
                'date' => xg_text('DATE'),
                'url' => xg_text('WEBSITE_ADDRESS'));
        self::$nonregVisibilityChoices = array(
                'everything' => xg_text('EVERYTHING'),
                'homepage' => xg_text('JUST_THE_HOMEPAGE'),
                'message' => xg_text('JUST_THE_SIGN_UP_PAGE'));
    }

    public function action_questions() {
        XG_SecurityHelper::redirectIfNotAdmin();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            /* @todo: validate */
            $this->forwardTo('saveQuestions');
            return;
        }
        if (! XG_App::appIsLaunched()) { return $this->redirectTo($this->_buildUrl('admin', 'launch')); } // BAZ-7608 [Jon Aquino 2008-05-13]

        $profilesWidget = W_Cache::getWidget('profiles');

        $profilesWidget->includeFileOnce('/lib/helpers/Profiles_ProfileQuestionHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Index_ProfileInfoFormHelper.php');
        $this->form = new XNC_Form(array(
                'showGenderFieldOnCreateProfilePage' => Index_ProfileInfoFormHelper::isShowingGenderFieldOnCreateProfilePage(),
                'showLocationFieldOnCreateProfilePage' => Index_ProfileInfoFormHelper::isShowingLocationFieldOnCreateProfilePage(),
                'showCountryFieldOnCreateProfilePage' => Index_ProfileInfoFormHelper::isShowingCountryFieldOnCreateProfilePage()));

        // How many question blanks to display by default?
        $this->profileQuestions = Profiles_ProfileQuestionHelper::getQuestions($profilesWidget);
        $this->initialQuestionCount = xg_count($this->profileQuestions);
        if ($this->initialQuestionCount == 0) { $this->initialQuestionCount = 3; }

        // If we're in the prelaunch ('gyo') sequence, various display elements
        // are different than manage (post-launch) mode
        $this->manage = XG_App::appIsLaunched();
        $this->displayPrelaunchButtons = !XG_App::appIsLaunched();
        if ($this->displayPrelaunchButtons) {
            $this->backLink = XG_App::getPreviousStepUrl();
            $this->nextLink = XG_App::getNextStepUrl();
        }
    }

    public function action_saveQuestions() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotAdmin();

        $profilesWidget = W_Cache::getWidget('profiles');
        $profilesWidget->includeFileOnce('/lib/helpers/Profiles_ProfileQuestionHelper.php');
        // When examining the User shape for the largest question counter,
        // ensure that it is at least as high as the largest question counter
        // in profiles/widget-configuration.xml (BAZ-7041) [Jon Aquino 2008-04-07]
        $minCounter = Profiles_ProfileQuestionHelper::maxCounter(Profiles_ProfileQuestionHelper::getQuestions($profilesWidget));
        // @todo should questions be private in a private app?
        $existingQuestions = array();
        foreach (Profiles_ProfileQuestionHelper::getQuestions($profilesWidget) as $question) {
            $existingQuestions[$question['questionCounter']] = $question;
        }
        $submittedQuestions = Profiles_ProfileQuestionHelper::prepareQuestionsFromSubmittedArray($_POST);
		$changed = ( count($existingQuestions) != xg_count($submittedQuestions) );
        $deleted = ( count($existingQuestions) >  xg_count($submittedQuestions) );
        foreach ($submittedQuestions as $position => $question) {
			if (!$changed) { // check until the first change.
				if ( !mb_strlen($question['questionCounter']) ) {
					$changed = true;
				} else {
					$sample = $existingQuestions[$question['questionCounter']];
					$sample['position'] = $question['position'];
					$changed = ($sample != $question);
				}
			}
            /* If the question is new or not compatible with the existing version, get a new
             * question counter */
             if ((! mb_strlen($question['questionCounter'])) ||
                 (! Profiles_ProfileQuestionHelper::areQuestionsCompatible($question, $existingQuestions[$question['questionCounter']]))) {
             $submittedQuestions[$position]['questionCounter'] = Profiles_ProfileQuestionHelper::updateUserShapeForQuestion($question, $profilesWidget, $minCounter);
            }
        }
        Profiles_ProfileQuestionHelper::putQuestions($profilesWidget, $submittedQuestions);

        $this->_widget->config['showGenderFieldOnCreateProfilePage'] = $_POST['showGenderFieldOnCreateProfilePage'] ? '1' : '0';
        $this->_widget->config['showLocationFieldOnCreateProfilePage'] = $_POST['showLocationFieldOnCreateProfilePage'] ? '1' : '0';
        $this->_widget->config['showCountryFieldOnCreateProfilePage'] = $_POST['showCountryFieldOnCreateProfilePage'] ? '1' : '0';
        $this->_widget->saveConfig();
        $profilesWidget->saveConfig();

        try {
            if($changed && XG_App::appIsLaunched() && !$deleted){
                XG_App::includeFileOnce('/lib/XG_ActivityHelper.php');
                XG_ActivityHelper::logActivityIfEnabled(XG_ActivityHelper::CATEGORY_NETWORK, XG_ActivityHelper::SUBCATEGORY_MESSAGE_QUESTIONS_UPDATE);
            }
        } catch (Exception $e) {
            error_log("Couldn't generate actiovity log item after profile question change: " . $e->getMessage());
        }
        /* Since (potentially) new profile questions have been saved, it's time to
         * update the searchability of the User object to take that into account */
        XG_App::includeFileOnce('/lib/XG_ShapeHelper.php');
        try {
            XG_ShapeHelper::setStandardIndexingForModel('User');
        } catch (Exception $e) {
            error_log("Couldn't update User searchability after profile question change: " . $e->getMessage());
        }
        if (! XG_App::appIsLaunched()) { return $this->redirectTo($this->_buildUrl('admin', 'launch')); } // BAZ-7608 [Jon Aquino 2008-05-13]
        //  Check for an explicit success target (e.g. launch)
        if (isset($_POST['successTarget']) && mb_strlen(trim($_POST['successTarget'])) > 0) {
            header('Location: ' . $_POST['successTarget']);
            exit;
        }
        else {
            $this->redirectTo('questions', 'membership', '?saved=1');
        }
    }

    public function action_getQuestion() {
        if (!XG_SecurityHelper::userIsAdmin()) {
            throw new XN_Exception("Not allowed");
        }
        $this->counter = isset($_GET['counter']) ? (integer) $_GET['counter'] : 1;
    }

    public function action_list() {
        $this->redirectTo('listMembers', 'membership');
    }

    public function action_listMembers() {
        XG_SecurityHelper::redirectIfNotAdmin();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        $this->statusSortable = (Index_MembershipHelper::addMemberStatus() === 0);
        $this->setupPagination();
        $filters = $this->searchFilters();
        if (!$_GET['sort']) {
            $_GET['sort'] = 'date_d';
        }
        list($sortBy, $sortOrder, $sortType) =  XG_QueryHelper::sortOrder($_GET['sort']);
        $this->memberInfo = User::find($filters, $this->start, $this->end,
                array($sortBy, $sortType), $sortOrder, TRUE);
        // TODO: Eliminate $screenNames and for loop by passing User objects directly into XG_Cache::profiles()  [Jon Aquino 2007-10-29]
        $screenNames = array();
        foreach ($this->memberInfo['users'] as $user) {
            $screenNames[$user->title] = $user->title;
        }
        $this->memberProfiles = XG_Cache::profiles($screenNames);
        $this->tabs = $this->tabs();
    }

    public function action_listAdministrators() {
        XG_SecurityHelper::redirectIfNotAdmin();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        $this->statusSortable = (Index_MembershipHelper::addMemberStatus() === 0); //TODO repeated code, share somehow
        $this->setupPagination();
        $filters = array_merge((array) $this->searchFilters(), array('admin' => true));
        list($sortBy, $sortOrder, $sortType) = XG_QueryHelper::sortOrder($_GET['sort']);
        $this->administratorInfo = User::find($filters, $this->start, $this->end, array($sortBy, $sortType), $sortOrder, TRUE);
        $this->administratorProfiles = XG_Cache::profiles($this->administratorInfo['users']);
        $this->tabs = $this->tabs();
    }

    public function action_listBanned() {
        XG_SecurityHelper::redirectIfNotAdmin();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        $this->statusSortable = (Index_MembershipHelper::addMemberStatus() === 0);
        $this->setupPagination();
        $filters = array_merge((array) $this->searchFilters(), array('blocked' => TRUE));
        list($sortBy, $sortOrder, $sortType) = XG_QueryHelper::sortOrder($_GET['sort']);
        $this->bannedInfo = User::find($filters, $this->start, $this->end,
                array($sortBy, $sortType), $sortOrder, TRUE /* cache */);
        if ($this->bannedInfo['numUsers'] == 0 && $_GET['q'] == '') {
            $opts = array();
            if ($_GET['saved']) {
                $opts['saved'] = 1;
            }
            $this->redirectTo('listMembers', 'membership', $opts);
            return;
        }
        // TODO: Eliminate $screenNames and for loop by passing User objects directly into XG_Cache::profiles()  [Jon Aquino 2007-10-29]
        $screenNames = array();
        foreach ($this->bannedInfo['users'] as $user) {
            $screenNames[$user->contributorName] = $user->contributorName;
        }
        $this->bannedProfiles = XG_Cache::profiles($screenNames);
        $this->tabs = $this->tabs();
    }

    /**
     * Displays people who have been invited to this network.
     *
     * Expected GET parameters:
     *     resendCount - number of invitations that were re-sent
     */
    public function action_listInvited() {
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->setupPagination();
        $filters = array();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        $invitations = Index_InvitationHelper::getUnusedInvitations($filters, $this->start, $this->end, $totalNumInvites, $profiles);
        $this->totalNumInvites = $totalNumInvites;
        if ($this->totalNumInvites == 0 && $_GET['q'] == '') { return $this->redirectTo('listMembers', 'membership'); }
        $this->users = array();
        XG_App::includeFileOnce('/lib/XG_MembershipHelper.php');
        foreach ($invitations as $invitation) {
            $this->users[] = array(
                    'name' => $invitation['displayName'],
                    'ningId' => $invitation['screenName'],
                    'email' => $invitation['emailAddress'],
                    'checkboxName' => 'inv_' . $invitation['id'],
                    'date' => $invitation['date'],
                    'statusHtml' => '<td><div class="invited">' . xg_html('INVITED_BY_X', xg_userlink($profiles[$invitation['inviter']])) . '</div></td>',
                    'status' => XG_MembershipHelper::INVITED);
        }
        $this->tabs = $this->tabs();
        $this->resendCount = intval($_GET['resendCount']);
        $this->cancelCount = intval($_GET['cancelCount']);
    }

    public function action_listPending() {
        XG_SecurityHelper::redirectIfNotAdmin();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        XG_App::includeFileOnce('/lib/XG_QueryHelper.php');
        $this->setupPagination();
        $this->statusSortable = (Index_MembershipHelper::addMemberStatus() === 0);
        $filters = array_merge((array) $this->searchFilters(), array('pending' => TRUE));
        list($sortBy, $sortOrder, $sortType) = XG_QueryHelper::sortOrder($_GET['sort']);
        $this->pendingInfo = User::find($filters, $this->start, $this->end,
                array($sortBy, $sortType), $sortOrder, TRUE /* cache */);
        if ($this->pendingInfo['numUsers'] == 0 && $_GET['q'] == '') {
            $opts = array();
            if ($_GET['saved']) {
                $opts['saved'] = 1;
            }
            $this->redirectTo('listMembers', 'membership', $opts);
            return;
        }
        $screenNames = array();
        $this->pendingUsers = array();
        foreach ($this->pendingInfo['users'] as $user) {
            $screenNames[$user->title] = $user->title;
            $this->pendingUsers[$user->title] = $user;
        }
        $this->pendingProfiles = XG_Cache::profiles($screenNames);
        $this->tabs = $this->tabs();

        $this->extraColumns = array('viewProfile' => true);
    }


    /**
     * Returns the IDs that are checked in the submitted list, or null after telling the current user that none is.
     *
     * @param $prefix string  what the names of the boxes start with
     * @param $action string  the action with the list
     */
    private function checkedIds($prefix, $action) {
        $this->_widget->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        $ids = Index_MembershipHelper::checkedIds($prefix);
        if (! $ids) { $this->forwardTo('message', 'error', array(xg_text('PLEASE_SELECT_A_MEMBER'), $this->_buildUrl('membership', $action))); }
        return $ids ?: null;
    }

    /** Returns to a list after its form has been processed. */
    private function returnTo($action, $parameters = array()) {
        $this->redirectTo($action, 'membership', array_filter(array('page' => (int) $_POST['page'] > 1 ? (int) $_POST['page'] : null, 'q' => $_POST['q']) + $parameters + array('saved' => 1)));
    }

    /**
     * Makes the checked members administrators, or ordinary members.
     *
     * Expected POST variables:
     *     operation - promote or demote
     *     user_<screen name> - for each member
     */
    public function action_saveMembers() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        // Only the owner is allowed to do that, not the other administrators
        XG_SecurityHelper::redirectIfNotOwner();
        if (! ($ids = $this->checkedIds('user_', 'listMembers'))) { return; }
        if (in_array($_POST['operation'], array('promote', 'demote'), true)) { $this->setAdministrators($ids, $_POST['operation'] === 'promote'); }
        $this->returnTo('listMembers');
    }

    /**
     * Makes the checked administrators ordinary members.
     */
    public function action_saveAdministrators() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotOwner();
        if (! ($ids = $this->checkedIds('user_', 'listAdministrators'))) { return; }
        if ($_POST['operation'] === 'demote') { $this->setAdministrators($ids, false); }
        $this->returnTo('listAdministrators');
    }

    private function setAdministrators(array $screenNames, $areAdministrators) {
        $userInfo = User::find(array('contributorName' => array('in', $screenNames)), 0, 100);
        foreach ($userInfo['users'] as $user) {
            if ($user->title == XN_Application::load()->ownerName) { continue; }
            User::setAdminStatus($user, $areAdministrators);
            $user->save();
        }
    }

    /**
     * Lets the checked people come back.
     */
    public function action_saveBanned() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotAdmin();
        if (! ($ids = $this->checkedIds('user_', 'listBanned'))) { return; }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        foreach (XN_Content::load($ids) as $user) {
            if ($user->type !== 'User') { continue; }
            User::setStatus($user, '');
            User::clearBannedMessageCounter($user);
            $user->save();

            //  Add the user to the site broadcast list unless he's chosen not
            //    to receive site broadcast messages (he was removed when banned)
            if ($user->my->emailSiteBroadcastPref !== 'N') {
                if ($set = XN_ProfileSet::load(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME)) {
                    $set->addMembers($user->contributorName);
                }
            }
        }
        $this->returnTo('listBanned');
    }

    /**
     * Sends the checked invitations again, or cancels them.
     *
     * Expected POST variables:
     *     operation - resend or cancel
     *     inv_<ID> - for each invitation
     */
    public function action_saveInvited() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotAdmin();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        if (! ($ids = $this->checkedIds('inv_', 'listInvited'))) { return; }
        if ($_POST['operation'] === 'cancel') {
            Index_InvitationHelper::deleteUnusedInvitations($ids);
            $this->returnTo('listInvited', array('cancelCount' => count($ids)));
        } elseif ($_POST['operation'] === 'resend') {
            Index_InvitationHelper::resendUnusedInvitations($ids);
            $this->returnTo('listInvited', array('resendCount' => count($ids)));
        }
    }

    /**
     * Accepts or declines the people who have applied for membership.
     *
     * Expected POST variables:
     *     operation - accept or decline
     *     user_<screen name> - for each person
     */
    public function action_savePending() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->_widget->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        if (! ($ids = $this->checkedIds('user_', 'listPending'))) { return; }
        foreach (XG_Cache::profiles(array_combine($ids, $ids)) as $screenName => $profile) {
            $user = User::load($screenName);
            if (! $user || ! User::isPending($screenName)) { continue; }
            if ($_POST['operation'] == 'accept') {
                Index_MembershipHelper::onAccept($profile, $user);
            } elseif ($_POST['operation'] == 'decline') {
                // TODO: Move this code into Index_MembershipHelper::onDecline(), to be consistent [Jon Aquino 2007-12-03]
                /* If a user is declined, it's as if they never applied */
                XN_Content::delete(W_Content::unwrap($user));
                /* Remove them from the USERS alias (BAZ-4606) */
                try {
                    $set = XN_ProfileSet::load(XN_ProfileSet::USERS);
                    if ($set) { $set->removeMember($screenName); }
                } catch (Exception $e) {
                }
            }
        }
        $this->returnTo('listPending');
    }

    protected function getMemberCounts() {
        $counts = array();
        $userInfo = User::find(array(), 0, 1, NULL, NULL, TRUE /* cache */);
        $counts['members'] = $userInfo['numUsers'];
        $userInfo = User::find(array('admin' => TRUE), 0, 1, NULL, NULL, TRUE /* cache */);
        $counts['administrators'] = $userInfo['numUsers'];
        $userInfo = User::find(array('blocked' => TRUE), 0, 1, NULL, NULL, TRUE /* cache */);
        $counts['banned'] = $userInfo['numUsers'];
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_InvitationHelper.php');
        Index_InvitationHelper::getUnusedInvitations(array(), 0, 1, $totalCount, $profiles);
        $counts['invited'] = $totalCount;
        $userInfo = User::find(array('pending' => TRUE), 0, 1, NULL, NULL, TRUE /* cache */);
        $counts['pending'] = $userInfo['numUsers'];
        return $counts;
    }

    protected function setupPagination() {
        XG_App::includeFileOnce('/lib/XG_PaginationHelper.php');
        XG_App::includeFileOnce('/lib/XG_MembershipHelper.php');
        $this->pageSize = 50;
        // Pages start at 1, not 0
        $this->page = isset($_GET['page']) ? (integer) $_GET['page'] : 1;
        $this->q = (isset($_GET['q']) ? $_GET['q'] : null);
        if ($this->page < 1) { $this->page = 1; }
        $this->start = ($this->page - 1) * $this->pageSize;
        $this->end = $this->start + $this->pageSize;
    }

    /**
     * Displays tabs for the member-management page. Called by the index widget and the groups widget.
     *
     * @param $currentTab string  text of the current tab
     * @param $tabs array  array of properties for each tab: text, count, url
     * @param $groupInviteLink string	group invite URI, if not provided the invite link will be the main invite link
     */
    public function action_tabs($currentTab, $tabs, $groupInviteLink = null) {
        $this->currentTab = $currentTab;
        $this->tabs = $tabs;
	$this->groupInviteLink = $groupInviteLink;
    }

    /**
     * Displays a table of users. Called by the index widget and the groups widget.
     *
     * @param $dateTitle string  title for the date column
     * @param $users array  array of properties for each user:
     *     name - text for the Name column
     *     profileUrl - URL of the person's profile page, or null to suppress linking to it
     *     ningId - the person's Ning ID, if available
     *     checkboxName - name for the checkbox, or null to hide the checkbox
     *     checkboxValue - value for the checkbox (defaults to "on")
     *     date - value for the date column, either in seconds since the epoch or ISO-8601 format
     *     statusHtml - HTML for the <td> element
     * @param $extraColumns array optional array of extra columns to display
     */
    public function action_table($dateTitle, $users, $extraColumns = array()) {
        $widget = W_Cache::getWidget('main');
        $this->showEmails = XG_SecurityHelper::userIsAdmin(XN_Profile::current()) || $widget->config['allowGroupAdminsEmailAccess'] == 'Y';
        $this->dateTitle = $dateTitle;
        $this->users = $users;
        $this->extraColumns = $extraColumns;
        $ningIds = array();
        foreach ($users as $user) {
            if ($user['ningId']) { $ningIds[] = $user['ningId']; }
        }
        XG_Cache::profiles($ningIds); // Prime the cache [Jon Aquino 2007-04-30]
    }

    /**
     * Sends a table with the profiles of all members.
     */
    public function action_downloadMemberData() {
        XG_SecurityHelper::redirectIfNotAdmin();
        $this->_widget->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        while (ob_get_level()) { ob_end_clean(); }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="members-' . xg_date('Y-m-d') . '.csv"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
        Index_MembershipHelper::exportMembers();
        exit;
    }

    /**
     * Add a memberStatus property to a batch of users that do not have it already, and schedule an asynchronous job to do the next batch if any left.
     *
     * This action is designed to be the endpoint of an XN_Job.
     */
    public function action_addMemberStatus() {
        if (! Collective_Jobs::isRunning()) { throw new Exception('Not allowed: this address is only for background jobs'); }
        header('HTTP/1.0 500 Internal Error');
        XG_App::includeFileOnce('/lib/XG_JobHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
        $remaining = Index_MembershipHelper::addMemberStatus();
        if ($remaining !== 0 && XG_JobHelper::allowChaining()) {
            Index_MembershipHelper::scheduleAddMemberStatus();
        }
        header('HTTP/1.0 200 OK');
    }

    /**
     * Converts the current member counts to an array of tab properties.
     *
     * @return array  array of properties for each tab: text, count, url
     */
    private function tabs() {
        $counts = $this->getMemberCounts();
        return array(
                array('text' => xg_text('MEMBERS'), 'count' => $counts['members'], 'url' => $this->_widget->buildUrl('membership', 'listMembers')),
                array('text' => xg_text('ADMINISTRATORS'), 'count' => $counts['administrators'], 'url' => $this->_widget->buildUrl('membership', 'listAdministrators')),
                array('text' => xg_text('PENDING'), 'count' => $counts['pending'], 'url' => $this->_widget->buildUrl('membership', 'listPending')),
                array('text' => xg_text('INVITED'), 'count' => $counts['invited'], 'url' => $this->_widget->buildUrl('membership', 'listInvited')),
                array('text' => xg_text('BANNED'), 'count' => $counts['banned'], 'url' => $this->_widget->buildUrl('membership', 'listBanned')));
    }

    /**
     * Determine the appropriate search filters for a member query.
     *
     * Optional $_GET variable: 'q'.  Used as text in search.
     */
    private function searchFilters() {
        if (isset($_GET['q'])) {
            return array('my->searchText' => array('likeic', $_GET['q']));
        } else {
            return array();
        }
    }
}

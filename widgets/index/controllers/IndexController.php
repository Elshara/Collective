<?php
XG_App::includeFileOnce('/lib/XG_Layout.php');
XG_App::includeFileOnce('/lib/XG_LayoutHelper.php');
XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
XG_App::includeFileOnce('/lib/XG_Message.php');
XG_App::includeFileOnce('/lib/XG_MetatagHelper.php');
XG_App::includeFileOnce('/lib/XG_FullNameHelper.php');

class Index_IndexController extends XG_BrowserAwareController {

    /** Characters of a message to the administrators. */
    const LONGEST_MESSAGE = 10000;

    /**
     * Pokes a hole in the app-wide privacy mechanism.
     *
     * @param $action string  The name of the action
     * @return boolean  Whether to bypass the privacy mechanism for the given action
     */
    public function action_overridePrivacy($action) {
        // Somebody who cannot sign in must be able to ask for help
        return in_array($action, array('asyncJob', 'report', 'feedback'), true);
    }

    /**
     * Displays the network's main page.
     */
    public function action_index() {
        /** Cache approach index-signedout */
        if (! ($this->_user->isLoggedIn() || XG_App::getLogoutCookie())) {
            $this->setCaching(array(crc32($_SERVER['QUERY_STRING'])), 300);
            // TODO: Better to use md5(XG_HttpHelper::currentUrl())  [Jon Aquino 2007-10-25]
        }

        $this->app = XN_Application::load();
        $this->isMainPage = true;
        $this->enabledModules = XG_ModuleHelper::getEnabledModules();
        $this->disabledModules = XG_ModuleHelper::getDisabledModules();
        $this->layoutName = 'index';
        $this->xgLayout = XG_Layout::load($this->layoutName);
        //  Use the contents of the 'layout' element within the document
        $this->layout = $this->xgLayout->getLayout()->documentElement;
        $this->layoutName = $this->xgLayout->getName();
        $this->layoutType = $this->xgLayout->getType();
    } // action_index()
    public function action_index_iphone() {
        /** Cache approach index-signedout */
        if (! ($this->_user->isLoggedIn() || XG_App::getLogoutCookie())) {
            $this->setCaching(array(crc32($_SERVER['QUERY_STRING'])), 300);
            // TODO: Better to use md5(XG_HttpHelper::currentUrl())  [Jon Aquino 2007-10-25]
        }
        $this->enabledModules = XG_ModuleHelper::getEnabledModules();
        $this->navEntries = XG_IPhoneHelper::getNavEntries();
    }

    /** @deprecated 2.0  Use XG_AuthorizationHelper::signUpUrl instead */
    public function action_signUp() {
        header('Location: ' . XG_AuthorizationHelper::signUpUrl($this->getSuccessTarget(), $_GET['groupToJoin']));
    }

    /** @deprecated 2.0  Use XG_AuthorizationHelper::signUpUrl instead */
    public function action_join() {
        header('Location: ' . XG_AuthorizationHelper::signUpUrl($this->getSuccessTarget(), $_GET['groupToJoin']));
    }

    /** @deprecated 2.0  Use XG_AuthorizationHelper::signInUrl instead */
    public function action_signIn() {
        header('Location: ' . XG_AuthorizationHelper::signInUrl($this->getSuccessTarget(), $_GET['groupToJoin']));
    }


    public function action_invite() {
        $this->redirectTo('new', 'invitation');
    }

    /**
     * What a non-owner sees before the app is launched
     */
    public function action_notLaunched() {
        if (XG_App::appIsLaunched()) {
            $this->redirectTo('index');
            return;
        }
    }

    public function action_banned() {
        $this->user = User::load($this->_user);
        if (!User::isBanned($this->user)) {
            $this->redirectTo('index', 'index');
            return;
        }

        //  Send submitted message if present / allowed
        if ($_SERVER['REQUEST_METHOD'] == 'POST' && User::canSendBannedMessage($this->user)) {
            $opts = array();
            $opts['body'] = isset($_POST['message']) ? trim($_POST['message']) : '';
            try {
				XG_Browser::execInEmailContext(array($this,'_sendBannedMessage'), $opts, $this->_user);
            } catch (Exception $e) {
            }

            User::sentBannedMessage($this->user);
            //  Notify of success
            $this->showNotification = true;
            $this->notificationMessage = xg_text('YOUR_REQUEST_HAS_BEEN_SENT');
            $this->notificationClass = 'success';
        }
        $this->showMessageArea = User::canSendBannedMessage($this->user);

    }

	// callback for sending messages
	public function _sendBannedMessage($opts, $from) { # void
		$msg = XG_Message_From_Banned::create($opts);
		$msg->send($from);
    }


    /**
     * What someone sees if they are signed in and their membership is pending
     */
    public function action_pending() {
        if (! $this->_user->isLoggedIn()) {
            $this->redirectTo('index','index');
            return;
        }
        $this->user = User::load($this->_user);
        if (! User::isPending($this->user)) {
            $this->redirectTo('index','index');
            return;
        }
        if (XG_App::homepageIsVisible()) { $this->continueUrl = '/'; }
    }

    /**
     * What someone sees if they are signed in and their membership is pending (iPhone-specific)
     */
    public function action_pending_iphone() {
        $this->action_pending();
    }

    
    /** The form for telling the administrators about a problem. */
    public function action_report() {
        $this->contact('report');
    }

    /** The form for telling the administrators what one thinks of the network. */
    public function action_feedback() {
        $this->contact('feedback');
    }

    /**
     * Shows a form for writing to the administrators, and sends what has been entered. Visitors can use it as well: they may
     * have problems signing in.
     *
     * @param $kind string  report or feedback
     */
    private function contact($kind) {
        $isMember = $this->_user->isLoggedIn();
        // Only our own pages are of interest; the browser may have come from anywhere
        $page = $_POST['referrer'] ?? $_SERVER['HTTP_REFERER'] ?? '';
        $this->page = is_string($page) && mb_strlen($page) < 1000 && strpos($page, xg_origin() . '/') === 0 ? $page : '';
        $this->kind = $kind;
        $this->categories = $kind == 'report' ? array('spam' => 'SPAM', 'abusive' => 'ABUSIVE', 'adult' => 'ADULT', 'fraud' => 'FRAUD', 'bug' => 'BUG', 'other' => 'OTHER') : array();
        $this->form = new XNC_Form(array('category' => 'other', 'message' => '', 'email' => ''));
        $this->errors = array();
        $this->isSent = ! empty($_GET['sent']);
        // The owner is only named where the pages of the members can be seen
        $this->showsOwner = $isMember || XG_App::everythingIsVisible();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $message = trim((string) $this->form->get('message'));
            $email = $isMember ? '' : trim((string) $this->form->get('email'));
            $category = $this->categories[(string) $this->form->get('category')] ?? 'OTHER';
            list($sender, $limit, $seconds) = $isMember ? array($this->_user->screenName, 20, 86400) : array(Collective_Request::address(), 5, 3600);
            if ($message === '') { $this->errors['message'] = xg_html('PLEASE_ENTER_A_MESSAGE'); }
            if (mb_strlen($message) > self::LONGEST_MESSAGE) { $this->errors['message'] = xg_html('TEXT_TOO_LONG', mb_strlen($message), self::LONGEST_MESSAGE); }
            if ($email !== '' && ! XG_ValidationHelper::isValidEmailAddress($email)) { $this->errors['email'] = xg_html('EMAIL_NOT_VALID'); }
            if (! $this->errors) {
                $captcha = $isMember ? null : XN_Auth_Captcha::create($_POST['captchaToken']);
                if ($captcha) { $captcha->value = $_POST['captchaValue']; }
                if (Collective_Session::tooMany('contact', $sender, $limit, $seconds)) { $this->errors[] = xg_html('TOO_MANY_ATTEMPTS'); }
                elseif ($captcha && ! $captcha->isSolved()) { $this->errors[] = xg_html('COULD_NOT_CONFIRM_PERSON'); }
            }
            if (! $this->errors) {
                Collective_Session::recordAttempt('contact', $sender);
                $options = array('body' => $message, 'email' => $email);
                if ($kind == 'report') { $mail = XG_Message_ReportThis::create($options + array('category' => xg_text($category), 'url' => $this->page)); }
                else {
                    $name = $isMember ? XG_UserHelper::getFullName($this->_user) : xg_text('SOMEBODY');
                    $mail = XG_Message_Feedback::create($options + array('heading' => xg_text('X_PROVIDED_THE_FOLLOWING_FEEDBACK_ON_Y', $name, XN_Application::load()->name)));
                }
                $mail->send($isMember ? $this->_user->screenName : null);
                $this->redirectTo($kind, 'index', array('sent' => 1));
                return;
            }
        }
        $this->captcha = $isMember || $this->isSent ? null : XN_Auth_Captcha::create();
        $this->render('contact');
    }

    /**
     * The /xn/detail/ID URL mapping should be mapped to this action, so that
     * the action can look up the mozzle that owns the content object, see if
     * that mozzle has an index/detail action, and then dispatch that action.
     */
    public function action_detail() {
        // If we can't find a URL, then just go to the homepage
        $url = xg_origin() . '/';
        $dispatched = false;
        try {
            if (! isset($_GET['id'])) {
                throw new Exception("No content object ID specified");
            }
            if (mb_strpos($_GET['id'], 'u_') === 0) {
                $screenName = str_replace('/', '', mb_substr($_GET['id'], 2)); // Remove trailing slash if necessary [Jon Aquino 2007-10-11]
                header('Location: ' . XG_HttpHelper::addParameter(xg_absolute_url(User::profileUrl($screenName)), 'xgp', $_GET['xgp']));
                exit;
            }
            if (mb_strpos($_GET['id'], 'f_') === 0) {
                $screenName = str_replace('/', '', mb_substr($_GET['id'], 2)); // Remove trailing slash if necessary [Jon Aquino 2007-10-11]
                header('Location: ' . xg_absolute_url('/friends/' . User::profileAddress($screenName)));
                exit;
            }
            $object = XN_Content::load($_GET['id']);
            if ($object && $object->my->mozzle) {
                // If the object is owned by the main mozzle then figure out
                // what to do right here.
                if ($object->my->mozzle == 'main') {
                    if ($object->type == 'User') {
                        $url = xg_origin() . '/profile/' . User::profileAddress($object->contributorName);
                    }
                }
                // Otherwise, hand off control to index/detail in the appropriate
                // mozzle
                else {
                    $mozzle = W_Cache::getWidget($object->my->mozzle);
                    if (in_array('index', (array) $mozzle->getControllerNames()) && ($mozzle->controllerHasAction('index','detail'))) {
                        $mozzle->dispatch('index','detail', array($object));
                        $dispatched = true;
                    }
                }
            }
        } catch (Exception $e) {
            error_log("/xn/detail problem: " . $e->getMessage());
            header("Location: $url");
            exit();
        }
        if (! $dispatched) {
            header("Location: $url");
            exit();
        }

    }

    /**
     * When a user signs out, we clean things up and take them to a special
     * version of the homepage (BAZ-1236). This action should be the target of
     * all sign out activity (e.g. where identity will redirect the user after
     * actually signing them out. In this action, we do any necessary clean up,
     * such as setting a special 'just logged out'
     * cookie, and redirect to the homepage. The homepage, if it notices the
     * special 'just logged out' cookie, unsets that cookie and displays the
     * "you have just signed out" message. (Putting the just-signed-out status
     * in a cookie keeps it out of the URL and potential bookmarks, etc.
     *
     * @deprecated 2.0  Use XG_AuthorizationHelper::signOutUrl instead
     */
    public function action_signOut() {
        header('Location: ' . XG_AuthorizationHelper::signOutUrl($_GET['target'] ? $_GET['target'] : xg_absolute_url('/')));
    }

    protected function getSuccessTarget() {
        $target = NULL;
        if ($_GET['target']) {
            $target = $_GET['target'];
        // Use referrer as target only if it's within this application!  BAZ-2481
        } else if (isset($_SERVER['HTTP_REFERER'])) {
            $parts = parse_url($_SERVER['HTTP_REFERER']);
            $host = $parts['host'];
            if ((!$host) || ($host == $_SERVER['HTTP_HOST'])) {
                $target = $_SERVER['HTTP_REFERER'];
            }
        }
        if (!$target) {
            $target = $_SERVER['HTTP_HOST'];
        }
        if (mb_substr($target, 0, 7) != 'http://') {
            $target = 'http://' . $target;
        }
        return $target;
    }

    /**
     * The SearchController in the main widget is interested to know what this widget
     * has to say about app-wide search queries. @see BAZ-3821
     *
     * @param $query XN_Query The query object to modify
     */
    public function action_annotateSearchQuery($query) {
        /* Exclude banned/blocked users (BAZ-4024) */
        User::addBlockedFilter($query, true);
        /* Exclude pending users (BAZ-4427) */
        User::addPendingFilter($query, true);
         /* Exclude unfinished users (BAZ-8509) */
        User::addUnfinishedFilter($query, true);
    }

    /**
     * Stub just to render the error template
     */
    public function action_error() { }

    /**
     * Stub just to render the error template (iPhone-specific)
     */
    public function action_error_iphone() { }

    /**
     * Called by an XN_Task.
     */
    public function action_asyncJob() { # void
        // TODO: Set HTTP status code to 500 on failure? [Jon Aquino 2008-03-21]
        XG_App::includeFileOnce('/lib/XG_JobHelper.php');
        $this->_asyncJobCompleted = 0;
        register_shutdown_function(array($this,'_trackAsyncJobFailures'));
        XG_JobHelper::dispatch($_REQUEST);
        $this->_asyncJobCompleted = 1;
    }

    //
    public function _trackAsyncJobFailures () { # void
        if (!$this->_asyncJobCompleted) {
            error_log("AsyncJob failure:".var_export($_REQUEST,TRUE));
        }
    }
}

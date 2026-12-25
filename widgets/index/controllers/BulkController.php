<?php

class Index_BulkController extends W_Controller {

    public function action_overridePrivacy($action) {
        /* Allow non-members to access removeByUser so they
         * can completely delete themselves (see BAZ-1637) */
        return ($action == 'removeByUser');
    }

    /**
     * Sets the privacy level for the network, one chunk of objects from the content store at a time.
     *
     * Should only be called via xn_out=json and by the app owner.
     *
     * Expected POST, with privacyLevel in querystring, with value of 'public' or 'private'.
     */
    public function action_setPrivacy() {
        // The following types should not have their privacy altered: Comment, Invitation, TopicCommenterLink, PageCommenterLink
        XG_SecurityHelper::redirectIfNotOwner();
        try {
            /* Requests must be POST, to impede spiders, but the privacyLevel is
             * passed in the query string to make it easier to provide the data to
             * the dojo widget that creates the link
             */
            if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception("Only POST requests permitted"); }
            $privacyLevel = $_GET['privacyLevel'];
            if ($privacyLevel !== 'public' && $privacyLevel !== 'private') { throw new Exception("Desired privacy level must be 'public' or 'private'"); }
            if (($privacyLevel === 'private') === XG_App::appIsPrivate()) {
                $this->contentChanged = 0;
                $this->contentRemaining = 0;
                return;
            }
            // Take the network offline to prevent people creating new content with the wrong privacy level while this is done.
            XG_App::setOnlineStatus(false); //TODO should only happen once and only then if desiredOnlineStatus is 'true'.

            $objectLimit = 30;
            $changed = 0;

            // First change all objects that have no mozzle or belong to 'main'.
            XG_App::includeFileOnce('/lib/XG_PrivacyHelper.php');
            $noMozzle = null;
            $changed += XG_PrivacyHelper::setContentPrivacy($objectLimit, ($privacyLevel === 'private'), $noMozzle);
            if ($changed >= $objectLimit) {
                $this->contentChanged = $changed;
                $this->contentRemaining = 1;
                return;
            }
            $changed += XG_PrivacyHelper::setContentPrivacy($objectLimit - $changed, ($privacyLevel === 'private'), 'main');
            if ($changed >= $objectLimit) {
                $this->contentChanged = $changed;
                $this->contentRemaining = 1;
                return;
            }

            // Now loop through all the other mozzles and change their objects.
            $bulkInfo = $this->bulkAction('bulk', 'setPrivacy', $objectLimit - $changed, array($privacyLevel));
            // Set these so the JSON message contains them
            $this->contentChanged = $bulkInfo['changed'];
            $this->contentRemaining = $bulkInfo['remaining'];

            if (! $this->contentRemaining) {
                // OK, we're done, set the network to it's new privacy
                XG_App::setNetworkPrivacyLevel($privacyLevel);
                // and open it up to everyone else again, if that's necessary.
                if ($_GET['finalOnlineStatus'] === 'true') {
                    XG_App::setOnlineStatus(true);
                }
                XG_Cache::invalidate(XG_Cache::INVALIDATE_ALL);
            }
        } catch (Exception $e) {
            $this->errorMessage = $e->getMessage();
            error_log($e->getMessage());
        }
    }

   /**
     * Removes everything that the given people have added, one chunk at a time, and bans them. People can also remove
     * themselves this way.
     *
     * Expected parameters:
     *     user - screen name of the person (GET or POST), or
     *     user_<screen name> - one parameter for each person who is checked in the list of members (POST)
     */
    public function action_removeByUser() {
        // How many content objects to delete per request
        $deleteLimit = 20;
        $username = '';
        try {
            if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception("Only POST requests permitted"); }
            $usernames = array_filter(array($_GET['user'] ? $_GET['user'] : $_POST['user']), 'is_string');
            if (! array_filter($usernames, 'strlen')) {
                $this->_widget->includeFileOnce('/lib/helpers/Index_MembershipHelper.php');
                $usernames = Index_MembershipHelper::checkedIds('user_');
            }
            if (! $usernames) { return $this->errorMessage = xg_text('PLEASE_SELECT_A_MEMBER'); }
	    
            $this->contentDeleted = $this->contentRemaining = 0;
            foreach ($usernames as $username) {
                $isLeaving = $username === $this->_user->screenName && ! XG_SecurityHelper::userIsOwner();
                if ($isLeaving && ! User::load($username)) { break; }
                if (! XG_SecurityHelper::currentUserCanDeleteUser($username)) { throw new Exception("Permission denied."); }
                $bulkInfo = $this->bulkAction('bulk', 'removeByUser', $deleteLimit - $this->contentDeleted, array($username));
                $this->contentDeleted += $bulkInfo['changed'];
                $this->contentRemaining += $bulkInfo['remaining'];
                if ($this->contentRemaining || $this->contentDeleted >= $deleteLimit) {
                    $this->contentRemaining = max(1, $this->contentRemaining);
                    break;
                }
            }
            // Somebody who leaves takes the account with them
            if ($isLeaving && ! $this->contentRemaining) { XN_Profile::_delete($username); }
        } catch (Exception $e) {
	    error_log("Removing user {$username} failed: {$e->getMessage()}");
	    $this->errorMessage = xg_text('BAN_FAILED_TRY_LATER');
        }
    }

    /**
     * For approving all content by a user, one chunk at a time. Should only
     * be called via xn_out=json and by the app owner.
     */
     public function action_approveByUser() {
        // How many content objects to approve per request
        $approveLimit = 20;
        try {
            if (! XG_SecurityHelper::userIsAdmin()) {
                throw new Exception("Permission denied.");
            }
            if ($_SERVER['REQUEST_METHOD'] != 'POST') {
                throw new Exception("Only POST requests permitted");
            }
            if (! (isset($_GET['user']) && mb_strlen($_GET['user']))) {
                throw new Exception("No user specified");
            }
            $bulkInfo = $this->bulkAction('bulk','approveByUser', $approveLimit, array($_GET['user']));
            // Set these so the JSON message contains them
            $this->contentApproved = $bulkInfo['changed'];
            $this->contentRemaining = $bulkInfo['remaining'];
        } catch (Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
     }

    /**
     * For approving all content that needs to be approved in a widget, one chunk
     * at a time. Should only be called via xn_out=json and by the app owner
     */
     public function action_approveAll() {
        // How many content objects to approve per request
        $approveLimit = 20;
        try {
            if (! XG_SecurityHelper::userIsAdmin()) {
                throw new Exception("Permission denied.");
            }
            if ($_SERVER['REQUEST_METHOD'] != 'POST') {
                throw new Exception("Only POST requests permitted");
            }
            if (! (isset($_GET['widget']) && mb_strlen($_GET['widget']))) {
                throw new Exception("No widget specified");
            }
            $bulkInfo = $this->bulkAction('bulk','approveAll', $approveLimit, array(), $_GET['widget']);
            // Set these so the JSON message contains them
            $this->contentApproved = $bulkInfo['changed'];
            $this->contentRemaining = $bulkInfo['remaining'];
        } catch (Exception $e) {
            $this->errorMessage = $e->getMessage();
        }
     }

     /**
      * For sending a message to everyone in the site. This doesn't invoke anything
      * on target mozzles, just iterates through all the users and sends the message
      */
     public function action_broadcast() {
          $messageLimit = 40;
          try {
              if (! XG_SecurityHelper::userIsAdmin()) {
                  throw new Exception("Permission denied.");
              }
              if ($_SERVER['REQUEST_METHOD'] != 'POST') {
                  throw new Exception("Only POST requests permitted");
              }
              if (! (isset($_POST['subject']) && mb_strlen(trim($_POST['subject'])))) {
                  throw new Exception("No subject specified");
              }
              if (! (isset($_POST['body']) && mb_strlen(trim($_POST['body'])))) {
                  throw new Exception("No subject specified");
              }
              if (! (isset($_POST['counter']) && mb_strlen($_POST['counter']) &&
              ctype_digit($_POST['counter']))) {
                  throw new Exception("No counter supplied");
              }

              $this->_widget->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
              /*  If we haven't yet created the site broadcast alias, create it
               *    now by iterating over the users in pages
               *  If counter > 1 we're iterating over users to build the alias
               */
              if (!XN_ProfileSet::load(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME)
                      || $_POST['counter'] > 0) {
                  $set = XN_ProfileSet::loadOrCreate(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME);
                  $changed = 0;
                  $remaining = 0;
                  // What is the starting and ending offset of this page?
                  $start = $_POST['counter'] * $messageLimit;
                  $end = $start + $messageLimit;
                  // Get this page's worth of users
                  $userInfo = User::find(array(), $start, $end, null, null, true);
                  foreach ($userInfo['users'] as $user) {
                      //  If the user has site broadcast messages turned on, add
                      //    him to the alias
                      if (Index_NotificationHelper::canSendToUser(
                              Index_NotificationHelper::SITE_BROADCAST_TYPE, $user)) {
                          $set->addMembers($user->contributorName);
                      }
                      $changed++;
                  }
                  // Don't let $remaining get below 0
                  $remaining = max(0, ($userInfo['numUsers'] - $end));
                  $this->contentSent = $changed;
                  $this->contentRemaining = $remaining;
              } else {
                  //  No need to iterate - just send the message
                  $this->contentSent = 1;
                  $this->contentRemaining = 0;
              }

              // If we've finished building the alias, send the message
              if ($this->contentRemaining < 1) {
                  $set = XN_ProfileSet::load(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME);
                  // Build the message we're going to send
                  XG_App::includeFileOnce('/lib/XG_Message.php');
		          $subject = mb_substr(strip_tags(trim($_POST['subject'])), 0, 200);
        		  $body = mb_substr(strip_tags(trim($_POST['body'])), 0, 2000);
                  $msg = new XG_Message_Broadcast($subject, $body, XN_Profile::current());

                  //  Send the message to the notification alias
                  $msg->send(Index_NotificationHelper::SITE_BROADCAST_ALIAS_NAME . '@lists');
                  //  BAZ-4473 Send the message to whoever sent the broadcast message too (the default notification excludes the sender)
                  $msg->send(XN_Profile::current()->screenName, XG_Message::siteReturnAddress());
              }
          } catch (Exception $e) {
              $this->errorMessage = $e->getMessage();
          }
     }


    protected function bulkAction($controller, $action, $changeLimit, $args = array(), $widgetToUse = null) {
        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        if (! is_null($widgetToUse)) {
            $enabledWidgets = array(W_Cache::getWidget($widgetToUse));
        } else {
            $enabledWidgets = XG_ModuleHelper::getEnabledModules();
            if ($enabledWidgets['groups']) {
                foreach (XG_GroupHelper::groupEnabledWidgetInstanceNames() as $groupEnabledWidgetInstanceName) {
                    $enabledWidgets[$groupEnabledWidgetInstanceName] = W_Cache::getWidget($groupEnabledWidgetInstanceName);
                }
            }
            uksort($enabledWidgets, array(self::class, 'sortWidgetsWithProfilesLast'));
        }
        $widgetCount = xg_count($enabledWidgets);
        $i = 0;
        $contentChanged = 0;
        $contentRemaining = 0;
        $argsToPass = $args;
        array_unshift($argsToPass, null);
        reset($enabledWidgets);
        while (($i < $widgetCount) && ($contentChanged < $changeLimit)) {
            $widget = current($enabledWidgets);
            if (in_array($controller, (array) $widget->getControllerNames()) && $widget->controllerHasAction($controller, $action)) {
                $argsToPass[0] = $changeLimit - $contentChanged;
                list($r, $html) = $widget->capture($controller,$action, $argsToPass);
                $contentChanged += $r['changed'];
                $contentRemaining += $r['remaining'];
            }
            $i++;
            next($enabledWidgets);
        }
        return array('changed' => $contentChanged, 'remaining' => $contentRemaining);
    }

    protected static function sortWidgetsWithProfilesLast($a,$b) {
        return ($a == 'profiles') ? 1 :
               (($b == 'profiles') ? -1 : strcasecmp($a,$b));
    }
}

<?php

/**
 * The methods in this controller provide wrappers for content/profile
 * addition during the initial setup process
 */
class Index_ContentController extends W_Controller {


    /**
     * Receives a picture or another file for a text that somebody is writing (see editor.js).
     *
     * Expected POST variables:
     *     file - the file
     *
     * The answer in JSON has the properties url, name and, for pictures, width and height; or error, a text for the person.
     */
    public function action_upload() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST (1480651297)'); }
        XG_App::includeFileOnce('/lib/XG_FileHelper.php');
        if (! User::isMember(XN_Profile::current())) { $this->error = xg_text('YOU_MUST_BE_SIGNED'); return; }
        if (! $_POST['file'] || $_POST['file:status']) { $this->error = XG_FileHelper::uploadErrorMessage($_POST['file'] ? $_POST['file:status'] : 4); return; }
        // Private: not everybody may be allowed to read the text
        list($file, $this->name) = XG_FileHelper::createUploadedFileObject('file', true);
        $this->url = $file->fileUrl('data');
        if (XG_FileHelper::isValidImageType('file')) { list($this->width, $this->height) = $file->imageDimensions('data'); }
    }

    /**
     * For the app owner to add their initial profile
     */
    public function action_profile() {
        XG_SecurityHelper::redirectIfNotAdmin();

        /* Pass the form target URL to the profile/edit action so that the submission stays within the
         * pre-launch flow */
        W_Cache::getWidget('profiles')->dispatch('settings','editProfileInfo', array($this->_buildUrl('content','profile')));
    }

   public function action_saveContent($widgets = null) {
        // Save the content as appropriate
        if (is_array($widgets)) {
            foreach ($widgets as $widgetName) {
                try {
                    $widget = W_Cache::getWidget($widgetName);
                    if ($widget && $widget->controllerHasAction('index','addContent')) {
                        $widget->dispatch('index','addContent');
                    }
                } catch (Exception $e) {
                    error_log('Save content error: ' . $e->getMessage());
                }
            }
        }

        //  Mark the step completed if we haven't yet
        if (!XG_App::allStepsCompleted()) {
            //  Mark the prelaunch step as completed if necessary
            XG_App::markStepCompleted('Add Content');
            $nextStep = XG_App::currentLaunchStepRoute();
        } else {
            $nextStep = null;
        }

        // Setup appropriate target if it's not prelaunch, but joinflow


        //  Check for an explicit success target (e.g. launch)
        if (isset($_POST['successTarget']) && mb_strlen($_POST['successTarget'])) {
            header('Location: ' . $_POST['successTarget']);
            exit;
        }
        // Check for a joinTarget (for the join-the-app flow)
        else if (isset($_POST['joinTarget']) && mb_strlen($_POST['joinTarget'])) {
            // After adding content, visit the invite page (BAZ-947)
            $this->redirectTo('invite','index', array('joinTarget' => $_POST['joinTarget']));
            return;
        }
        else {
            if (is_null($nextStep)) {
                //  We're editing post-sequence - redisplay the form
                $this->redirectTo('content','content',array('saved' => 1));
            } else {
                //  Redirect to the new current step
                $this->redirectTo($nextStep['actionName'], $nextStep['controllerName']);
            }
        }
   }

    /**
     *  Called via dojo POST - subscribes the current user to the notification
     *    alias for the specified content object.
     *
     *  GET variables:
     *    id - ID of content object to start following
     */
    public function action_startFollowing() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            error_log('not a post');
            throw new Exception('startFollowing can only be called by POST!');
        }
        if (!isset($_GET['id']) || !($obj = XN_Content::load($_GET['id']))) {
            error_log('bad ID ' . $_GET['id']);
            throw new Exception('couldn\'t load object with ID ' . $_GET['id'] . '!');
        }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        Index_NotificationHelper::startFollowing($obj);
        $this->success = '1';
    }

    /**
     *  Called via dojo POST - unsubscribes the current user from the notification
     *    alias for the specified content object.
     *
     *  GET variables:
     *    id - ID of content object to stop following
     */
    public function action_stopFollowing() {
        if ($_SERVER['REQUEST_METHOD'] != 'POST') {
            throw new Exception('stopFollowing can only be called by POST!');
        }
        if (!isset($_GET['id']) || !($obj = XN_Content::load($_GET['id']))) {
            throw new Exception('couldn\'t load object with ID ' . $_GET['id'] . '!');
        }
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_NotificationHelper.php');
        Index_NotificationHelper::stopFollowing($obj);
        $this->success = '1';
    }

   protected function setupPrelaunchBacklink() {
        $this->displayPrelaunchButtons = !XG_App::appIsLaunched();
        if ($this->displayPrelaunchButtons) {
            $this->backLink = XG_App::getPreviousStepUrl();
            $this->nextLink = XG_App::getNextStepUrl();
        }
   }
}

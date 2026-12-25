<?php
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');

class Index_AppearanceController extends W_Controller {

    public function action_edit() {
        XG_SecurityHelper::redirectIfNotAdmin();
        if ($_SERVER['REQUEST_METHOD'] == 'POST') {
            $this->forwardTo('save');
            return;
        }

        $this->defaults = array();
        $this->imagePaths = array();
        Index_AppearanceHelper::getAppearanceSettings(NULL, $this->defaults,
                $this->imagePaths);
        $this->fontOptions = Index_AppearanceHelper::getFontAlternatives();
        $this->themes = Index_AppearanceHelper::getThemeNames();

        $this->submitUrl = W_Cache::getWidget('main')->buildUrl('appearance', 'edit');

        //  If we're in the prelaunch ('gyo') sequence, the buttons at the bottom
        //    change
        $this->displayPrelaunchButtons = !XG_App::appIsLaunched();
        if ($this->displayPrelaunchButtons) {
            $this->backLink = XG_App::getPreviousStepUrl();
            $this->nextLink = XG_App::getNextStepUrl();
        }

        // TODO: use capturePartial() once available [2008-09-23 - Travis S]
        try {
            ob_start();
            $this->renderPartial('fragment_success', 'admin');
            $this->successMessageIfAny = ob_get_clean();
        } catch (Exception $e) {
            ob_end_clean();
            throw $e;
        }
    }  // action_edit()


    public function action_save() {
        XG_SecurityHelper::redirectIfNotAdmin();
        Index_AppearanceHelper::setAppearanceSettings(NULL, $_POST);

        //  Mark the step completed if we haven't yet
        if (!XG_App::allStepsCompleted()) {
            //  Mark the prelaunch step as completed if necessary
            XG_App::markStepCompleted('Appearance');
        }

        //  Check for an explicit success target (e.g. launch)
        if (isset($_POST['successTarget']) && mb_strlen($_POST['successTarget']) > 0) {
            header('Location: ' . $_POST['successTarget']);
            exit;
        }
        else {
            if (XG_App::appIsLaunched()) {
                //  We're editing post-sequence - redisplay the form
                $this->redirectTo('edit', 'appearance', array('saved' => 1));
            } else {
                //  Redirect to the new current step
                $nextStep = XG_App::currentLaunchStepRoute();
                $this->redirectTo($nextStep['actionName'], $nextStep['controllerName']);
            }
        }
    }  // action_save()

    /**
     *  Action called via dojo to get settings of a specific theme
     *
     *   Theme name is provided in the theme GET parameter - if it's absent
     *     we return the settings for the currently applied sitewide theme
     */
    public function action_getThemeSettings() {
        $theme = (string) $_GET['theme'];
        if ($theme !== '') {
            $isKnown = in_array($theme, Index_AppearanceHelper::getThemeNames(), true);
            $path = NF_APP_BASE . $this->_widget->buildResourceUrl('css/themes/' . $theme);
            $themeCss = $isKnown ? (string) @file_get_contents($path . '.css') : '';
            $customCss = $isKnown ? (string) @file_get_contents($path . '-custom.css') : '';
        } else {
            $themeCss = (string) Index_AppearanceHelper::getThemeCss();
            $customCss = (string) Index_AppearanceHelper::getCustomCss(null);
        }
        if ($themeCss !== '') {
            list($settings, $paths) = Index_AppearanceHelper::parseCss($themeCss);
            $fontKeys = array_flip((array) Index_AppearanceHelper::getFontAlternatives());
            $this->colors = array();
            $this->fonts = array();
            $this->images = array();
            $this->imageRepeat = array();
            foreach ($settings as $key => $value) {
                if (mb_substr($key, -mb_strlen('Color')) == 'Color') {
                    $this->colors[$key] = $value;
                }
                else if (mb_substr($key, -mb_strlen('Font')) == 'Font') {
                    $this->fonts[$key] = $fontKeys[$value];
                }
                else if (mb_substr($key, -mb_strlen('_repeat')) == '_repeat') {
                    $this->imageRepeat[mb_substr($key, 0, -mb_strlen('_repeat'))]
                            = $value;
                }
            }
            foreach ($paths as $key => $value) {
                $this->images[$key] = $value;
            }
            if ($customCss !== '') { $this->customCss = $customCss; }
        }
    } // action_getThemeSettings()

}

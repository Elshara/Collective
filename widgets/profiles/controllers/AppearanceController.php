<?php
XG_App::includeFileOnce('/lib/XG_AppearanceTemplateHelper.php');
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_ManageHelper.php');

/** Edits the appearance of the current member's page. */
class Profiles_AppearanceController extends W_Controller {

    protected function _before() {
        XG_App::enforceMembership('index','index');
    }

    public function action_edit() {
        XG_SecurityHelper::redirectToSignInPageIfSignedOut();
        $url = XG_HttpHelper::profileUrl($this->_user->screenName);
        if (! XG_App::membersCanCustomizeTheme()) {
            $this->redirectTo($url);
            return;
        }
        $this->user = User::load($this->_user);
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') { return; }
        Index_AppearanceHelper::save($this->user, $_POST);
        if (isset($_POST['theme'])) {
            $this->redirectTo('edit', 'appearance');
            return;
        }
        $this->_widget->includeFileOnce('/lib/helpers/Profiles_ActivityLogHelper.php');
        Profiles_ActivityLogHelper::createProfileUpdateItem($this->_user->screenName);
        $this->redirectTo($url);
    }
}

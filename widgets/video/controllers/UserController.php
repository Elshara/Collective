<?php

class Video_UserController extends W_Controller {
    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Video_FullNameHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_HtmlHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_HttpHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_JsonHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_ContentHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_VideoHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Video_PrivacyHelper.php');
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        Video_PrivacyHelper::checkMembership();
        XG_HttpHelper::trimGetAndPostValues();
    }

    /**
     * Shows the user page.
     * TODO: Right now it simply redirects to the the listForContributor page.
     *       The question is, do we need both of these pages ?
     */
    public function action_show() {
        $this->redirectTo('listForContributor', 'video', $_GET);
    }

    public function action_settings() {
        header('Location: ' . W_Cache::getWidget('profiles')->buildUrl('profile','settings'));
        exit();
    }

    /** The network has one list of members for all features. */
    public function action_list() {
        $this->redirectTo(W_Cache::getWidget('profiles')->buildUrl('friend', 'list', isset($_GET['searchFor']) ? array('q' => $_GET['searchFor']) : null));
    }

    public function action_listFriends() {
        if (! isset($_GET['screenName'])) { XG_SecurityHelper::redirectIfNotMember(); }
        $this->redirectTo(User::quickFriendsUrl($_GET['screenName'] ?? $this->_user->screenName));
    }
}

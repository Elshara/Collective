<?php

class Photo_UserController extends W_Controller {
    protected function _before() {
        $this->_widget->includeFileOnce('/lib/helpers/Photo_FullNameHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_HtmlHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_SecurityHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_JsonHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_ContentHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_PhotoHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_UserHelper.php');
        $this->_widget->includeFileOnce('/lib/helpers/Photo_PrivacyHelper.php');
        XG_App::includeFileOnce('/lib/XG_TagHelper.php');
        Photo_PrivacyHelper::checkMembership();
        XG_HttpHelper::trimGetAndPostValues();
    }

    /**
     * Shows the user page.
     */
    public function action_show() {
        if (array_key_exists('screenName', $_GET)) {
            $this->redirectTo('listForContributor', 'photo', $_GET);
        } else {
            $this->redirectTo('listForContributor', 'photo', array_merge($_GET, array('screenName' => $this->_user->screenName)));
        }
    }

    public function action_settings() {
        header('Location: ' . W_Cache::getWidget('profiles')->buildUrl('profile','settings'));
        exit();
    }

    public function action_favorize() {
        try {
            session_start();
            if ((!$this->_user->isLoggedIn())&&(isset($_GET['after']))) {
                //the action to take after sign-in/up is stored on a cookie see BAZ-1492
                $_SESSION[$_GET['after']] = 'favorize_'.$_GET['photoId'];
                $target = $this->_buildUrl('user', 'favorize', '?photoId=' . $_GET['photoId'].'&after='.$_GET['after']);
            }
            XG_SecurityHelper::redirectIfNotMember($target);
            XG_JoinPromptHelper::joinGroupOnSave();
            $photoId = $_REQUEST['photoId'];
            $get_allowed = ($_SESSION[$_GET['after']] == 'favorize_'.$photoId);
            if (($_SERVER['REQUEST_METHOD'] != 'POST')&&(!$get_allowed)) {
                $this->redirectTo('show', 'photo', '?id=' . $_GET['photoId']);  // BAZ-3314 [Jon Aquino 2007-06-07]
                return;
            }
            $user = Photo_UserHelper::load($this->_user);
            if (Photo_UserHelper::hasFavorite($user, $photoId)) {
                if($get_allowed){
                    unset($_SESSION[$_GET['after']]);
                    $this->redirectTo('show', 'photo', '?id=' . $_GET['photoId']);
                    return;
                }else{
                    return Photo_JsonHelper::outputAndExit(array());
                }
            }

            $photo = Photo_ContentHelper::findByID('Photo', $photoId);
            if ($this->error = Photo_SecurityHelper::checkVisibleToCurrentUser($this->_user, $photo)) {
                $this->render('error', 'index');
                return;
            }
            Photo_UserHelper::addFavorite($user, $photoId);
            $user->save();
            $photo->addfavorite();
            $photo->save();
            XN_Cache::invalidate(XG_CacheExpiryHelper::favoritePhotosChangedCondition($this->_user->screenName));
            if($get_allowed){
                unset($_SESSION[$_GET['after']]);
                $this->redirectTo('show', 'photo', '?id=' . $_GET['photoId']);
            }else{
                Photo_JsonHelper::outputAndExit(array('html' => xg_html('PHOTO_IS_FAVORITE_OF', $photo->my->favoritedCount)));
            }
        } catch (Exception $e) {
            Photo_JsonHelper::handleExceptionInAjaxCall($e);
        }
    }

    public function action_defavorize() {
        try {
            XG_SecurityHelper::redirectIfNotMember();
            XG_JoinPromptHelper::joinGroupOnDelete();
            if ($_SERVER['REQUEST_METHOD'] != 'POST') { throw new Exception('Not a POST'); }
            $photoId = $_REQUEST['photoId'];
            // Must be logged in to defavorize
            if (! $this->_user->isLoggedIn()) {
                throw new Exception('Forbidden');
            }
            $user = Photo_UserHelper::load($this->_user);
            // Can only defavorize someting that's been favorized
            if (! Photo_UserHelper::hasFavorite($user, $photoId)) {
                return Photo_JsonHelper::outputAndExit(array());
            }
            $photo = Photo_ContentHelper::findByID('Photo', $photoId);
            if ($this->error = Photo_SecurityHelper::checkVisibleToCurrentUser($this->_user, $photo)) {
                throw new Exception('Forbidden');
            }
            Photo_UserHelper::removeFavorite($user, $photoId);
            $photo->removeFavorite();
            $user->save();
            $photo->save();
            XN_Cache::invalidate(XG_CacheExpiryHelper::favoritePhotosChangedCondition($this->_user->screenName));
            Photo_JsonHelper::outputAndExit(array('html' => $photo->my->favoritedCount ? xg_html('PHOTO_IS_FAVORITE_OF', $photo->my->favoritedCount) : ''));
        } catch (Exception $e) {
            header("HTTP/1.0 403 Forbidden");
        }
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

<?php

/**
* Contains utility functions for dealing with security and privacy issues.
*/
class Music_SecurityHelper {
    
    private static function assertIsXnProfile($curUser) {
        if (!($curUser instanceof XN_Profile)) {
            throw new Exception('$curUser must be an XN_Profile');
        }
    }
    
    public static function checkCurrentUserCanAddMusic($curUser) {
        XG_SecurityHelper::assertIsXnProfile($curUser);
        if (XG_SecurityHelper::failed(XG_SecurityHelper::checkCurrentUserIsSignedIn($curUser))) {
            return XG_SecurityHelper::checkCurrentUserIsSignedIn($curUser);
        }
        $widget = W_Cache::current('W_Widget');
        switch ($widget->config['addMusicPermission']) {
            case 'me':
                return XG_SecurityHelper::checkCurrentUserIsAppOwner($curUser);
            case 'friends':
                return XG_SecurityHelper::checkCurrentUserIsAppOwnerOrFriendOf($curUser, XN_Application::load()->ownerName);
            case 'all':
                return null;
            default:
                throw new Exception("Shouldn't get here");
        }
    }
    
    public static function isApprovalRequired() {
        return XG_App::contentIsModerated();
    }
    
    /**
     * Returns whether the current user can in fact share the specified track.
     *
     * @param XN_Content|W_Content track the Track to share
     * @return whether the current user is allowed to share the topic
     */
    public static function currentUserCanShare($track) {
        return ! XN_Profile::current()->isLoggedIn() || XG_App::canSendInvites(XN_Profile::current());
    }
    
    public static function addVisibilityFilter($curUser, $query) {
        self::assertIsXnProfile($curUser);
        if (XG_SecurityHelper::checkCurrentUserIsAdmin($curUser) == null) {
            return;
        }
        if ($curUser->isLoggedIn()) {
            $query->filter(XN_Filter::any(
                    XN_Filter('my.visibility','=','all'),
                    XN_Filter::all(XN_Filter('my.visibility','=','friends'),
                                   XN_Filter('contributor', 'in', XN_Query::FRIENDS())),
                    XN_Filter::all(XN_Filter('my.visibility','in',array('me', 'friends')),
                                   XN_Filter('contributorName', '=', $curUser->screenName))));
        } else {
            $query->filter('my.visibility', '=', 'all');
        }
        return $query;
    }

    /** Returns the code with which people who are not members see the players and feeds of a private network. */
    public static function embeddableAccessCode() {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        return XG_EmbeddableHelper::accessCode();
    }

    /** Whether a player or feed may show its content. @param $urlParameters array  x - access code */
    public static function canAccessEmbeddableData($urlParameters) {
        XG_App::includeFileOnce('/lib/XG_EmbeddableHelper.php');
        return XG_EmbeddableHelper::isAllowed($urlParameters);
    }
    
}
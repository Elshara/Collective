<?php

/**
 * Answers who may see what, by the same rules as the pages of the objects.
 *
 * It is for contents that appear outside of their own pages, e.g., in search results and notifications. Whether the
 * whole network is closed to somebody is not its business; XG_App takes care of that.
 */
class XG_VisibilityHelper {

    /**
     * Returns whether somebody may see an object.
     *
     * @param $content XN_Content|W_Content
     * @param $screenName string  the person, or null for visitors who are not signed in
     * @return boolean
     */
    public static function canSee($content, $screenName) {
        $my = $content->my;
        $isOwn = $screenName && $content->contributorName === $screenName;
        $isAdmin = self::isAdmin($screenName);
        switch ($content->type) {
            case 'User':
                return $isOwn || $isAdmin || ! in_array($my->xg_index_status, array('blocked', 'pending', 'unfinished'), true);
            case 'Group':
                if ($my->deleted === 'Y') { return false; }
                $status = $screenName ? GroupMembership::loadOrCreate($content, $screenName)->my->status : null;
                if ($isAdmin || $status === 'admin') { return true; }
                return $my->approved !== 'N' && ($my->groupPrivacy !== 'private' || $status === 'member');
            case 'Event':
                return $isOwn || $my->privacy == Event::ANYONE || ($screenName && EventAttendee::getStatuses($screenName, $content) != EventAttendee::NOT_INVITED);
            case 'Note':
                return $isAdmin || $my->visibility !== 'A';
            case 'Comment':
                $parent = self::load($my->attachedTo);
                if (! $parent || ! self::canSee($parent, $screenName)) { return false; }
                return $my->approved !== 'N' || $isOwn || $isAdmin || $parent->contributorName === $screenName;
        }
        if ($my->groupId) {
            $group = self::load($my->groupId);
            if (! $group || ! self::canSee($group, $screenName)) { return false; }
        }
        if ($isOwn) { return true; }
        if ($content->type === 'BlogPost' && $my->publishStatus !== 'publish') { return false; }
        if ($isAdmin && $content->type !== 'BlogPost') { return true; } // see BlogPost::find()
        if ($my->approved === 'N' || $my->hidden === 'Y') { return false; }
        switch ((string) $my->visibility) {
            case '': case 'all': return true;
            case 'friends': return $screenName && XG_ContactHelper::getFriendStatusFor($screenName, $content->contributorName) === 'friend';
        }
        return false;
    }

    /**
     * Loads the objects that canSee() needs for many objects at once.
     *
     * @param $contents array  XN_Content objects
     */
    public static function prepare($contents) {
        $ids = array();
        foreach ($contents as $content) {
            foreach (array($content->type === 'Comment' ? $content->my->attachedTo : null, $content->my->groupId) as $id) {
                if ($id) { $ids[$id] = $id; }
            }
        }
        foreach (array_chunk($ids, 100) as $chunk) {
            try { XG_Cache::content($chunk); } catch (Exception $e) { } // some may be deleted
        }
    }

    private static function load($id) {
        try {
            return $id ? XG_Cache::content($id) : null;
        } catch (Exception $e) {
            return null; // deleted
        }
    }

    private static function isAdmin($screenName) {
        $profile = $screenName ? XG_Cache::profiles($screenName) : null;
        return $profile && XG_SecurityHelper::userIsAdmin($profile);
    }
}

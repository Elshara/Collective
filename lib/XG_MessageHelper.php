<?php

/**
 * Collects what e-mails say about the network and its members.
 */
class XG_MessageHelper {

    /** Whether to describe the network as if it were new (true) or busy (false); null finds out. For the message tester. */
    static public $forceSparse = NULL;

    /** From this number of members on, the network has something to show. */
    const ENOUGH_MEMBERS = 5;

    /**
     * Returns what a member has contributed, e.g., "12 photos" and "3 events".
     *
     * @param $screenName string  the member
     * @return array  phrases, most important first
     */
    public static function getUserCounters($screenName) {
        if (! $screenName || ! $user = User::load($screenName)) { return array(); }
        $eventCount = 0;
        if (! $user->my->viewEventsPermission || $user->my->viewEventsPermission == 'all') {
            EventWidget::init();
            $eventCount = EventAttendee::getUpcomingEvents($screenName, 1, true)->totalCount;
        }
        $archive = $user->my->xg_profiles_blogPostArchive ? unserialize($user->my->xg_profiles_blogPostArchive, array('allowed_classes' => false)) : array();
        $postCount = 0;
        foreach ((array) ($archive['all'] ?? array()) as $year) { $postCount += array_sum((array) $year); }
        W_Cache::getWidget('profiles')->includeFileOnce('/lib/helpers/Profiles_CachedCountHelper.php');
        return self::phrases(array(
                'N_FRIENDS' => Profiles_CachedCountHelper::instance()->getApproximateNumberOfFriendsOnNetworkFor($screenName),
                'N_PHOTOS_2' => $user->my->xg_photo_photoCount,
                'N_EVENTS' => $eventCount,
                'N_VIDEOS_2' => $user->my->xg_video_videoCount,
                'N_DISCUSSIONS' => $user->my->xg_forum_activityCount,
                'N_BLOG_POSTS' => $postCount,
                'N_MUSIC' => $user->my->xg_music_trackCount));
    }

    /**
     *  Returns message parts that are common for all emails.
     *  Used for checking messages for spam.
     *  In the hash that is returned keys are names used to display to user.
     *
     *  @return     hash
     */
    public static function getDefaultMessageParts() {
        return !XG_SecurityHelper::userIsAdmin() ? array() : array(
            xg_html('NETWORK_NAME') => XN_Application::load()->name,
            xg_html('NETWORK_TAGLINE') => XG_MetatagHelper::appTagline(),
            xg_html('NETWORK_DESCRIPTION') => XG_MetatagHelper::appDescription(),
        );
    }

    /**
     * Describes what there is on the network.
     *
     * @return array  sparse: whether there are too few members to mention numbers; contents: phrases such as
     *         "120 members" and "300 photos", or just the names of the features if it is sparse
     */
    public static function initAboutNetwork() {
        XG_App::includeFileOnce('/lib/XG_ModuleHelper.php');
        $names = array('photo' => 'PHOTOS', 'video' => 'VIDEOS', 'music' => 'MUSIC', 'forum' => 'DISCUSSIONS', 'groups' => 'GROUPS', 'events' => 'EVENTS');
        $enabled = array();
        foreach (XG_ModuleHelper::getEnabledModules() as $module) { $enabled[$module->root] = true; }
        $counts = XN_Query::create('Content_Count')->filter('owner')->rollup('type')->execute();
        $sparse = self::$forceSparse ?? ($counts['User'] ?? 0) < self::ENOUGH_MEMBERS;
        if ($sparse) { return array('sparse' => true, 'contents' => array_values(array_map('xg_text', array_intersect_key($names, $enabled) + array('BLOGS')))); }
        $count = static fn ($module, $type) => isset($enabled[$module]) && ($counts[$type] ?? 0) > self::ENOUGH_MEMBERS ? $counts[$type] : 0;
        return array('sparse' => false, 'contents' => self::phrases(array(
                'N_MEMBERS' => User::find(array(), 0, 1)['numUsers'],
                'N_PHOTOS_2' => $count('photo', 'Photo'),
                'N_MUSIC' => $count('music', 'Track'),
                'N_VIDEOS_2' => $count('video', 'Video'),
                'N_DISCUSSIONS' => $count('forum', 'Topic'),
                'N_EVENTS' => $count('events', 'Event'),
                'N_BLOG_POSTS' => ($counts['BlogPost'] ?? 0) > self::ENOUGH_MEMBERS ? $counts['BlogPost'] : 0)));
    }

    /** Turns numbers, by the name of their text, into phrases; leaves out zeros. */
    private static function phrases(array $numbers) {
        $phrases = array();
        foreach ($numbers as $name => $number) {
            if ($number > 0) { $phrases[] = xg_text($name, $number); }
        }
        return $phrases;
    }

    /**
     * Returns the beginning of something that a member has written, without formatting. Returns an empty string
     * if the administrators have decided that e-mails must not contain what members write.
     *
     * @param $html string  e.g., the description of a comment
     */
    public static function excerpt($html, $length = 600) {
        if (W_Cache::getWidget('main')->privateConfig['noMessageInNotification']) { return ''; }
        return Collective_Text::excerpt(Collective_Text::fromHtml((string) $html), $length);
    }
}

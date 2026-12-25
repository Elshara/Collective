<?php
/**
 * What members can add to the network: for the "Create" menu at the top of every page and for the welcome box.
 */
class XG_CreateHelper {

    /**
     * Returns the pages on which the current member can add something.
     *
     * @return array  kind => array with icon (see xg_icon()), text and url
     */
    public static function links() {
        if (! User::isMember(XN_Profile::current())) { return array(); }
        $isOn = array_filter(XG_ModuleHelper::getEnabledModules());
        $url = function ($widget, $controller, $action) { return W_Cache::getWidget($widget)->buildUrl($controller, $action); };
        $links = array();
        if (isset($isOn['photo'])) { $links['photo'] = array('image', xg_text('ADD_PHOTOS3'), $url('photo', 'photo', 'new')); }
        if (isset($isOn['video'])) { $links['video'] = array('video', xg_text('ADD_A_VIDEO2'), $url('video', 'video', 'new')); }
        if (isset($isOn['music'])) { $links['music'] = array('music', xg_text('ADD_MUSIC3'), $url('music', 'track', 'new')); }
        if (isset($isOn['forum']) && self::canAddTopics()) { $links['topic'] = array('forum', xg_text('START_A_DISCUSSION2'), $url('forum', 'topic', 'new')); }
        if (W_Cache::getWidget('profiles')->config['showBlogsTab']) { $links['blog'] = array('pencil', xg_text('ADD_A_BLOG_POST'), $url('profiles', 'blog', 'new')); }
        if (isset($isOn['events'])) {
            XG_App::includeFileOnce('/widgets/events/lib/helpers/Events_SecurityHelper.php');
            if (Events_SecurityHelper::currentUserCanCreateEvent()) { $links['event'] = array('calendar', xg_text('ADD_AN_EVENT2'), $url('events', 'event', 'new')); }
        }
        if (isset($isOn['groups'])) {
            W_Cache::getWidget('groups')->includeFileOnce('/lib/helpers/Groups_SecurityHelper.php');
            if (Groups_SecurityHelper::currentUserCanCreateGroup()) { $links['group'] = array('people', xg_text('CREATE_A_GROUP'), $url('groups', 'group', 'new')); }
        }
        if (XG_App::canSeeInviteLinks(XN_Profile::current())) { $links['invite'] = array('mail', xg_text('INVITE_FRIENDS2'), '/invite'); }
        foreach ($links as $kind => $link) { $links[$kind] = array_combine(array('icon', 'text', 'url'), $link); }
        return $links;
    }

    /** Returns HTML for a list of links with icons. */
    public static function html($links, $attributes = '') {
        $html = '';
        foreach ($links as $link) { $html .= '<li><a href="' . xnhtmlentities($link['url']) . '">' . xg_icon($link['icon']) . ' ' . xnhtmlentities($link['text']) . '</a></li>'; }
        return $html === '' ? '' : "<ul$attributes>$html</ul>";
    }

    private static function canAddTopics() {
        $forum = W_Cache::getWidget('forum');
        W_Cache::push($forum); // the categories are those of the current widget
        $forum->includeFileOnce('/lib/helpers/Forum_SecurityHelper.php');
        $canAdd = Forum_SecurityHelper::currentUserCanSeeAddTopicLinks();
        W_Cache::pop($forum);
        return $canAdd;
    }
}

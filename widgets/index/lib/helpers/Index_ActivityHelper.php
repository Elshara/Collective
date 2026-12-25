<?php

/**
 * The administrators' settings for "Latest Activity".
 */
class Index_ActivityHelper {

    /** Returns what can be shown or not: setting of the activity widget => array(label, whether it is shown now) */
    public static function settings() {
        return array_filter(array(
            'logNewContent' => array(xg_text('NEW_CONTENT'), XG_App::logNewContent()),
            'logNewComments' => array(xg_text('NEW_COMMENTS'), XG_App::logNewComments()),
            'logFriendships' => array(xg_text('NEW_FRIENDSHIPS'), XG_App::logFriendships()),
            'logNewMembers' => array(xg_text('NEW_MEMBERS'), XG_App::logNewMembers()),
            'logNewEvents' => isset(XG_ModuleHelper::getEnabledModules()['events']) ? array(xg_text('NEW_EVENTS'), XG_App::logNewEvents()) : null,
            'logProfileUpdates' => array(xg_text('MEMBER_UPDATES'), XG_App::logProfileUpdates())));
    }

    /** Saves the settings: $post contains Y or N for each of them. */
    public static function save($post) {
        $widget = W_Cache::getWidget('activity');
        foreach (self::settings() as $name => $setting) {
            if (isset($post[$name])) { $widget->config[$name] = $post[$name] === 'Y' ? 'Y' : 'N'; }
        }
        $widget->saveConfig();
        XG_Cache::invalidate('recent-activity-items');
    }
}

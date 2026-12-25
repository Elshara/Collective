<?php

/**
 * Useful functions for the settings about who may see and join the network, and what members may do.
 */
class Index_PrivacyHelper {

    /** Who may see and join: value => settings of the main widget */
    const ACCESS = array(
        'everything' => array('appPrivacy' => 'public', 'nonregVisibility' => 'everything'),
        'homepage' => array('appPrivacy' => 'public', 'nonregVisibility' => 'homepage'),
        'members' => array('appPrivacy' => 'private', 'allowJoin' => 'all'),
        'invited' => array('appPrivacy' => 'private', 'allowJoin' => 'invited'));

    /** The switches: name => setting of the main widget, its value for "on", and its value for "off" */
    const SWITCHES = array(
        'approveMembers' => array('moderateMembers', 'yes', 'no'),
        'groupCreation' => array('onlyAdminsCanCreateGroups', 'no', 'yes'),
        'approveGroups' => array('moderateGroups', 'yes', 'no'),
        'eventCreation' => array('onlyAdminsCanCreateEvents', 'no', 'yes'),
        'approveMedia' => array('moderate', 'yes', 'no'),
        'enableMusicDownload' => array('disableMusicDownload', 'no', 'yes'),
        'allowCustomizeTheme' => array('membersCanCustomizeTheme', 'yes', 'no'),
        'allowCustomizeLayout' => array('membersCanCustomizeLayout', 'yes', 'no'));

    /** Returns the key of ACCESS that applies now. */
    public static function access() {
        if (XG_App::appIsPrivate()) { return XG_App::allowJoinByAll() ? 'members' : 'invited'; }
        return W_Cache::getWidget('main')->config['nonregVisibility'] === 'homepage' ? 'homepage' : 'everything';
    }

    /** Returns which switches are on: array(name => boolean) */
    public static function switches() {
        return array(
            'approveMembers' => XG_App::membersAreModerated(),
            'groupCreation' => XG_App::membersCanCreateGroups(),
            'approveGroups' => XG_App::groupsAreModerated(),
            'eventCreation' => XG_App::membersCanCreateEvents(),
            'approveMedia' => XG_App::contentIsModerated(),
            'enableMusicDownload' => ! XG_App::musicDownloadIsDisabled(),
            'allowCustomizeTheme' => XG_App::membersCanCustomizeTheme(),
            'allowCustomizeLayout' => XG_App::membersCanCustomizeLayout());
    }

    /**
     * Saves the form.
     *
     * @param $post array  access: key of ACCESS; Y or N for each of the SWITCHES. What is missing stays as it is.
     */
    public static function save($post) {
        $widget = W_Cache::getWidget('main');
        $wasPrivate = XG_App::appIsPrivate();
        if (isset($post['access'])) {
            if (! is_string($post['access']) || ! isset(self::ACCESS[$post['access']])) { throw new Exception('Unknown value of access'); }
            foreach (self::ACCESS[$post['access']] as $name => $value) { $widget->config[$name] = $value; }
        }
        foreach (self::SWITCHES as $name => list($setting, $on, $off)) {
            if (isset($post[$name])) { $widget->config[$setting] = $post[$name] === 'Y' ? $on : $off; }
        }
        $widget->saveConfig();
        if (XG_App::appIsPrivate() !== $wasPrivate) { XG_PrivacyHelper::setContentPrivacy(! $wasPrivate); }
        XG_Cache::invalidate(XG_Cache::INVALIDATE_ALL); // pages for visitors
    }
}

<?php
W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_SetupHelper.php');

/**
 * The frame of the pages on which the owner and the administrators manage the network.
 */
class Index_ManageHelper {

    /**
     * Returns everything that can be managed by the person who is signed in.
     *
     * @return array  title of the group => (key => array(icon, title, description, address))
     */
    public static function areas() {
        XG_App::includeFileOnce('/lib/XG_TabLayout.php');
        $isOwner = XG_SecurityHelper::userIsOwner();
        $main = W_Cache::getWidget('main');
        $forum = W_Cache::getWidget('forum');
        $areas = array(
            xg_text('YOUR_NETWORK') => array(
                'appProfile' => $isOwner ? array('info', xg_text('NETWORK_INFORMATION'), xg_text('MANAGE_INFORMATION_ABOUT'), $main->buildUrl('admin', 'appProfile')) : null,
                'appearance' => array('palette', xg_text('APPEARANCE'), xg_text('MANAGE_APPEARANCE_ABOUT'), $main->buildUrl('appearance', 'edit')),
                'features' => array('layout', xg_text('FEATURES'), xg_text('MANAGE_FEATURES_ABOUT'), $main->buildUrl('feature', 'add')),
                'tabs' => XG_TabLayout::isEnabled() ? array('tabs', xg_text('TAB_MANAGER'), xg_text('MANAGE_TABS_ABOUT'), $main->buildUrl('tablayout', 'edit')) : null,
                'forum' => $forum && $forum->privateConfig['isEnabled'] ? array('forum', xg_text('MANAGE_FORUM'), xg_text('MANAGE_FORUM_ABOUT'), $forum->buildUrl('manage', 'index')) : null,
                'activity' => array('activity', xg_text('LATEST_ACTIVITY'), xg_text('MANAGE_ACTIVITY_ABOUT'), $main->buildUrl('activity', 'edit')),
                'language' => array('language', xg_text('LANGUAGE_EDITOR'), xg_text('MANAGE_LANGUAGE_ABOUT'), $main->buildUrl('language', 'list'))),
            xg_text('YOUR_MEMBERS') => array(
                'members' => array('people', xg_text('MEMBERS'), xg_text('MANAGE_MEMBERS_ABOUT'), $main->buildUrl('membership', 'listMembers')),
                'questions' => array('question', xg_text('PROFILE_QUESTIONS'), xg_text('MANAGE_QUESTIONS_ABOUT'), $main->buildUrl('membership', 'questions')),
                'privacy' => $isOwner ? array('lock', xg_text('PRIVACY_FEATURE_CONTROLS'), xg_text('MANAGE_PRIVACY_ABOUT'), $main->buildUrl('privacy', 'edit')) : null,
                'broadcast' => array('megaphone', xg_text('BROADCAST_MESSAGE'), xg_text('MANAGE_BROADCAST_ABOUT'), $main->buildUrl('membership', 'broadcast'))),
            xg_text('SPREAD_THE_WORD') => array(
                'invite' => XG_App::canSeeInviteLinks(XN_Profile::current()) ? array('mail', xg_text('INVITE_PEOPLE'), xg_text('MANAGE_INVITE_ABOUT'), '/invite') : null,
                'seo' => $isOwner ? array('search', xg_text('SEARCH_ENGINES'), xg_text('MANAGE_SEO_ABOUT'), $main->buildUrl('site', 'seo')) : null,
                'badges' => array('badge', xg_text('BADGES_AND_WIDGETS'), xg_text('MANAGE_BADGES_ABOUT'), $main->buildUrl('embeddable', 'edit'))),
            xg_text('OPERATION') => array(
                'system' => $isOwner ? array('server', xg_text('SYSTEM_AND_EMAIL'), xg_text('MANAGE_SYSTEM_ABOUT'), $main->buildUrl('site', 'system')) : null,
                'policies' => $isOwner ? array('document', xg_text('POLICIES'), xg_text('MANAGE_POLICIES_ABOUT'), $main->buildUrl('site', 'policies')) : null,
                'tracking' => $isOwner ? array('code', xg_text('ANALYTICS'), xg_text('MANAGE_TRACKING_ABOUT'), $main->buildUrl('admin', 'tracking')) : null));
        return array_filter(array_map('array_filter', $areas));
    }

    /**
     * Returns the start of a page: the menu with all areas, the heading, and a message if something has just been saved.
     *
     * @param $area string  key of the area, which is highlighted in the menu; '' for the overview
     * @param $title string  the heading
     * @param $text string  an introduction, as HTML
     * @return string  HTML
     */
    public static function start($area, $title, $text = '') {
        if (Index_SetupHelper::isActive()) {
            $html = '<div class="xg_manage is-setup">';
        } else {
            $overview = xnhtmlentities(W_Cache::getWidget('main')->buildUrl('admin', 'manage'));
            $html = '<div class="xg_manage"><nav class="xg_manage_menu" aria-label="' . xg_html('MANAGE') . '"><ul><li' . ($area === '' ? ' class="this"' : '') . '><a href="' . $overview . '"' . ($area === '' ? ' aria-current="page"' : '') . '>' . xg_html('OVERVIEW') . '</a></li></ul>';
            foreach (self::areas() as $name => $items) {
                $html .= '<h2>' . xnhtmlentities($name) . '</h2><ul>';
                foreach ($items as $key => list(, $label, , $url)) {
                    $html .= '<li' . ($key === $area ? ' class="this"' : '') . '><a href="' . xnhtmlentities($url) . '"' . ($key === $area ? ' aria-current="page"' : '') . '>' . xnhtmlentities($label) . '</a></li>';
                }
                $html .= '</ul>';
            }
            $html .= '</nav>' . ($area === '' ? '' : '<p class="xg_manage_back"><a href="' . $overview . '">‹ ' . xg_html('MANAGE') . '</a></p>');
        }
        return $html . '<div class="xg_manage_main"><h1>' . xnhtmlentities($title) . '</h1>' . ($text === '' ? '' : "<p class=\"xg_intro\">$text</p>") . self::savedMessage();
    }

    public static function end() {
        return '</div></div>';
    }

    /** Says that the changes have been saved, if the form has just been sent. */
    public static function savedMessage() {
        return empty($_GET['saved']) ? '' : '<p class="success" role="status">' . xg_html('YOUR_CHANGES_HAVE_BEEN_SAVED') . '</p>';
    }

    /** Returns a message about a problem, as HTML; nothing if there is none. */
    public static function error($text) {
        return (string) $text === '' ? '' : '<p class="errordesc" role="alert">' . xnhtmlentities($text) . '</p>';
    }

    /**
     * Returns a field with its label.
     *
     * @param $name string  ID of the field
     * @param $label string  text
     * @param $fieldHtml string  the field, as HTML
     * @param $help string  an explanation, as HTML
     * @return string  HTML
     */
    public static function field($name, $label, $fieldHtml, $help = '') {
        return '<div class="xg_field"><label for="' . xnhtmlentities($name) . '">' . xnhtmlentities($label) . '</label>' . $fieldHtml . ($help === '' ? '' : "<small>$help</small>") . '</div>';
    }

    /** Returns a checkbox that always sends a value: Y or N. */
    public static function check($name, $isChecked, $label, $help = '') {
        return '<div class="xg_field"><input type="hidden" name="' . $name . '" value="N"><label class="xg_check"><input type="checkbox" name="' . $name . '" value="Y"' . ($isChecked ? ' checked' : '') . '><span>'
                . xnhtmlentities($label) . '</span></label>' . ($help === '' ? '' : "<small>$help</small>") . '</div>';
    }

    /**
     * Returns the HTML of a choice between a few possibilities that need an explanation.
     *
     * @param $choices array  value => array(label, HTML of the explanation)
     * @param $label string  what is chosen, for people who cannot see the heading
     */
    public static function choice($name, $choices, $selected, $label) {
        $html = '<div class="xg_choice" role="radiogroup" aria-label="' . xnhtmlentities($label) . '">';
        foreach ($choices as $value => list($title, $help)) {
            $html .= '<div class="xg_field"><label class="xg_check"><input type="radio" name="' . $name . '" value="' . $value . '"' . ((string) $value === (string) $selected ? ' checked' : '') . ' required><span>'
                    . xnhtmlentities($title) . '</span></label>' . ($help === '' ? '' : "<small>$help</small>") . '</div>';
        }
        return $html . '</div>';
    }

    /** Returns the buttons with which an entry of a list is moved or removed; see rows(). They work without scripts, too. */
    public static function rowButtons($i) {
        $button = static function ($name, $value, $text, $icon, $more = '') {
            return '<button type="submit" name="' . $name . '" value="' . $value . '"' . $more . ' title="' . xg_html($text) . '" aria-label="' . xg_html($text) . '">' . xg_icon($icon) . '</button>';
        };
        return '<span class="xg_row_buttons">' . $button('move', "$i:-1", 'MOVE_UP', 'up', ' data-move="-1"') . $button('move', "$i:1", 'MOVE_DOWN', 'down', ' data-move="1"')
                . $button('remove', $i, 'REMOVE', 'close') . '</span>';
    }

    /**
     * Returns the entries of a list that was sent with a form, in the order of the form,
     * after doing what the buttons for moving and removing entries ask for.
     *
     * @param $name string  name of the fields: name[0][title], name[1][title], ...
     */
    public static function rows($name) {
        $rows = array_filter((array) ($_POST[$name] ?? array()), 'is_array');
        if (is_string($_POST['remove'] ?? null)) { unset($rows[$_POST['remove']]); }
        if (is_string($_POST['move'] ?? null) && preg_match('/^(\w+):(-?1)$/', $_POST['move'], $match)) {
            $keys = array_map('strval', array_keys($rows));
            $i = array_search($match[1], $keys, true);
            $other = $i + (int) $match[2];
            if ($i !== false && isset($keys[$other])) {
                $rows = array_values($rows);
                list($rows[$i], $rows[$other]) = array($rows[$other], $rows[$i]);
            }
        }
        return array_values($rows);
    }

    /** Returns the options of a list. */
    public static function options($choices, $selected) {
        $html = '';
        foreach ($choices as $value => $label) {
            $html .= '<option value="' . xnhtmlentities((string) $value) . '"' . ((string) $value === (string) $selected ? ' selected' : '') . '>' . xnhtmlentities($label) . '</option>';
        }
        return $html;
    }

    // Overview ---------------------------------------------------------------------------------------

    /**
     * Returns what waits for a decision of the person who is signed in: photos, videos, groups, members and comments.
     *
     * @return array  each entry: a link, as HTML
     */
    public static function approvalLinks() {
        $links = array();
        foreach (XG_ModuleHelper::getEnabledModules() as $module) {
            if (! $module->controllerHasAction('index', 'approvalLink')) { continue; }
            list(, $html) = $module->capture('index', 'approvalLink') ?: array(null, '');
            if (preg_match_all('@<a\b.*?</a>@su', (string) $html, $matches)) { $links = array_merge($links, $matches[0]); }
        }
        return $links;
    }

    /**
     * Returns what the owner or the administrators should look at.
     *
     * @return array  each entry: kind (bad, note or good), HTML, address of the page where it can be changed or null
     */
    public static function attention() {
        $list = array();
        $main = W_Cache::getWidget('main');
        $approvals = self::approvalLinks();
        if ($approvals) { $list[] = array('note', xg_html('WAITING_FOR_YOUR_APPROVAL') . ' ' . implode(', ', $approvals), null); }
        if (! XG_SecurityHelper::userIsOwner()) { return $list; }
        $app = XN_Application::load();
        $system = $main->buildUrl('site', 'system');
        if ($app->publishedState !== 'Y') { $list[] = array('bad', xg_html('NETWORK_IS_OFFLINE'), null); }
        if (Collective_Settings::get('mail.last_error')) { $list[] = array('bad', xg_html('EMAIL_COULD_NOT_BE_SENT'), $system); }
        if (Collective_Settings::get('jobs.last_run', 0) < time() - 2 * 86400) { $list[] = array('note', xg_html('NO_CRON_JOB_YET'), $system); }
        if (! Collective_Request::isSecure()) { $list[] = array('note', xg_html('NO_HTTPS_YET'), null); }
        if (trim((string) $main->config['description']) === '') { $list[] = array('note', xg_html('NO_DESCRIPTION_YET'), $main->buildUrl('admin', 'appProfile')); }
        if (! Collective_Seo::iconUrl(64)) { $list[] = array('note', xg_html('NO_ICON_YET'), $main->buildUrl('admin', 'appProfile')); }
        return $list;
    }

    /**
     * Returns how much there is in the network.
     *
     * @return array  each entry: title, number, how many of them are from the last seven days
     */
    public static function figures() {
        $figures = array();
        foreach (array('User' => array('MEMBERS', null), 'Photo' => array('PHOTOS', 'photo'), 'Video' => array('VIDEOS', 'video'), 'Topic' => array('DISCUSSIONS', 'forum'),
                'BlogPost' => array('BLOG_POSTS', null), 'Event' => array('EVENTS', 'events'), 'Group' => array('GROUPS', 'groups'), 'Comment' => array('COMMENTS', null)) as $type => list($title, $widget)) {
            if ($widget && ! XG_ModuleHelper::getModule($widget)) { continue; }
            $figures[] = array(xg_text($title), self::count($type), self::count($type, date('c', time() - 7 * 86400)));
        }
        return $figures;
    }

    private static function count($type, $since = null) {
        $query = XN_Query::create('Content')->filter('owner')->filter('type', '=', $type)->end(1)->alwaysReturnTotalCount(true);
        if ($since) { $query->filter('createdDate', '>', $since, XN_Attribute::DATE); }
        $query->execute();
        return $query->getTotalCount();
    }
}

<?php

/**
 * Finds contents and members of the whole network, and describes them for the page with the results.
 */
class Index_SearchHelper {

    const PAGE_SIZE = 20;

    /** So many results are shown at most, the best first. */
    const MOST_RESULTS = 200;

    const EXCERPT_LENGTH = 220;

    /** The kinds of results that people can choose: text key, icon, the feature that has to be switched on, and types. */
    const KINDS = array(
        'members' => array('MEMBERS', 'people', null, array('User')),
        'photos' => array('PHOTOS', 'image', 'photo', array('Photo', 'Album')),
        'videos' => array('VIDEOS', 'video', 'video', array('Video')),
        'discussions' => array('DISCUSSIONS', 'forum', 'forum', array('Topic')),
        'posts' => array('BLOG_POSTS', 'pencil', 'profiles', array('BlogPost')),
        'events' => array('EVENTS', 'calendar', 'events', array('Event')),
        'groups' => array('GROUPS', 'people', 'groups', array('Group')),
        'notes' => array('NOTES', 'document', 'notes', array('Note')),
        'pages' => array('PAGES', 'document', null, array('Page')),
        'comments' => array('COMMENTS', 'comment', null, array('Comment')));

    /** What a single object is called. */
    const NAMES = array('Photo' => 'PHOTO', 'Album' => 'ALBUM', 'Video' => 'VIDEO', 'Topic' => 'DISCUSSION', 'BlogPost' => 'BLOG_POST', 'Event' => 'EVENT', 'Group' => 'GROUP', 'Note' => 'NOTE',
            'Page' => 'PAGE', 'Comment' => 'COMMENT');

    /**
     * Returns the kinds of results that this network has.
     *
     * @return array  key => plain text
     */
    public static function kinds() {
        $types = array_flip(Collective_Db::column('SELECT DISTINCT type FROM {content}'));
        $kinds = array();
        foreach (self::KINDS as $key => list($text, , $feature, $own)) {
            if (($feature === null || Index_FeatureHelper::isEnabled($feature)) && array_intersect_key(array_flip($own), $types)) { $kinds[$key] = xg_text($text); }
        }
        return $kinds;
    }

    /**
     * Searches for contents and members that the current user may see.
     *
     * @param $words string  what somebody has typed
     * @param $kind string  one of the keys of kinds(), or an empty text for all
     * @param $page integer  number of the page, starting at 1
     * @return array  array(XN_Content objects of this page, number of all results, which is at most MOST_RESULTS)
     */
    public static function find($words, $kind, $page) {
        $types = array();
        foreach ($kind ? array($kind => true) : self::kinds() as $key => $text) { $types = array_merge($types, self::KINDS[$key][3]); }
        if (! $types) { return array(array(), 0); }
        $query = XN_Query::create('Search')->begin(0)->end(self::MOST_RESULTS)
                ->filter('fulltext', 'like', $words)
                ->filter('type', 'in', $types)
                ->filter('my.approved', '!like', 'N');
        self::addVisibilityFilter($query);
        // What is said in private groups is only of interest to people who are signed in; whether they are members of the group is checked below
        if (! XN_Profile::current()->isLoggedIn()) { XG_QueryHelper::addExcludeFromPublicSearchFilter($query, true); }
        XG_ModuleHelper::dispatchToEnabledModules('index', 'annotateSearchQuery', array($query));
        $contents = XG_QueryHelper::contentFromSearchResults($query->execute());
        // The query cannot know everything, e.g., that a comment belongs to something that is only for friends.
        // The number of results must not tell either that there is more.
        XG_VisibilityHelper::prepare($contents);
        $viewer = XN_Profile::current()->isLoggedIn() ? XN_Profile::current()->screenName : null;
        $results = array();
        foreach ($contents as $content) {
            if (XG_VisibilityHelper::canSee($content, $viewer)) { $results[] = $content; }
        }
        return array(array_slice($results, ($page - 1) * self::PAGE_SIZE, self::PAGE_SIZE), count($results));
    }

    /**
     * Leaves out most of what the current user may not see, so that it does not use up the places among the first results.
     * This is not XG_SecurityHelper::addVisibilityFilter(), which knows nothing about notes and other things with their own rules.
     */
    private static function addVisibilityFilter($query) {
        $person = XN_Profile::current();
        if (XG_SecurityHelper::userIsAdmin($person)) { return; }
        $isForAll = XN_Filter::all(XN_Filter('my.visibility', '!like', 'me'), XN_Filter('my.visibility', '!like', 'friends'));
        $query->filter(! $person->isLoggedIn() ? $isForAll : XN_Filter::any($isForAll,
                XN_Filter('contributorName', '=', $person->screenName),
                XN_Filter::all(XN_Filter('my.visibility', '=', 'friends'), XN_Filter('contributor', 'in', XN_Query::FRIENDS()))));
    }

    /**
     * Describes results for the page.
     *
     * @param $contents array  XN_Content objects
     * @param $words string  what somebody has typed
     * @return array  one array for each object: type (plain text; empty for members), icon, title (plain text), url, picture (address or null),
     *         excerpt (HTML), profile (the author, or the member), date, group (XN_Content or null)
     */
    public static function describe($contents, $words) {
        $names = $parents = array();
        foreach ($contents as $content) {
            $names[$content->contributorName] = $content->contributorName;
            if ($content->type === 'Comment') { $parents[$content->my->attachedTo] = $content->my->attachedTo; }
        }
        $profiles = $names ? XG_Cache::profiles($names) : array();
        $parents = $parents ? XG_Cache::content($parents) : array();
        $groups = Group::groupsForObjects($contents);
        $paths = Collective_Routes::pathsOf(array_map(static function ($content) { return $content->id; }, $contents));
        $results = array();
        foreach ($contents as $content) {
            $profile = $profiles[$content->contributorName] ?? null;
            $text = $content->type === 'User' ? '' : Collective_Text::fromHtml((string) $content->description);
            $results[] = array(
                'type' => isset(self::NAMES[$content->type]) ? self::capitalized(xg_text(self::NAMES[$content->type])) : '',
                'icon' => self::icon($content->type),
                'title' => self::title($content, $profile, $parents[$content->my->attachedTo] ?? null),
                'url' => $paths[$content->id] ?? '/xn/detail/' . $content->id,
                'picture' => self::picture($content, $profile),
                'excerpt' => self::excerpt($text, $words),
                'profile' => $profile,
                'date' => $content->createdDate,
                'group' => $groups[$content->my->groupId] ?? null);
        }
        return $results;
    }

    private static function icon($type) {
        foreach (self::KINDS as list(, $icon, , $types)) {
            if (in_array($type, $types, true)) { return $icon; }
        }
        return 'document';
    }

    private static function title($content, $profile, $parent) {
        if ($content->type === 'User') { return xg_username($profile); }
        if ($content->type === 'Comment') {
            if ($parent && $parent->type === 'User') { return xg_text('COMMENT_FOR') . ' ' . xg_username(XG_Cache::profiles($parent->contributorName)); }
            return xg_text('COMMENT_ON') . ' ' . ($parent && trim((string) $parent->title) !== '' ? $parent->title : xg_text('UNTITLED'));
        }
        $title = $content->type === 'BlogPost' ? BlogPost::getTextTitle($content) : trim((string) $content->title);
        return $title === '' ? xg_text('UNTITLED') : $title;
    }

    /** Returns the address of a small picture, or null. */
    private static function picture($content, $profile) {
        if ($content->type === 'User') { return $profile ? XG_UserHelper::getThumbnailUrl($profile, 96, 96) : null; }
        if ($content->type === 'Group') { return Group::hasIcon($content) ? Group::iconUrl($content, 96) : null; }
        if (! in_array($content->type, array('Photo', 'Album', 'Video', 'Event'), true)) { return null; }
        $image = XG_SeoHelper::image($content);
        return $image ? XG_HttpHelper::addParameters($image['url'], array('width' => 96, 'crop' => '1:1')) : null;
    }

    /**
     * Returns the part of a text in which the words occur.
     *
     * @param $text string  plain text
     * @param $words string  what somebody has typed
     * @return string  HTML in which the words are marked
     */
    public static function excerpt($text, $words) {
        preg_match_all('/[\p{L}\p{N}]+/u', $words, $matches);
        $words = array_filter(array_unique($matches[0]), static function ($word) { return mb_strlen($word) > 1; });
        $pattern = $words ? '/(?<![\p{L}\p{N}])(' . implode('|', $words) . ')/iu' : null;
        $start = 0;
        if ($pattern && preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE)) {
            $before = mb_strlen(substr($text, 0, $match[0][1]));
            if ($before > self::EXCERPT_LENGTH / 2) {
                // Starts with a whole word
                $space = mb_strpos($text, ' ', $before - (int) (self::EXCERPT_LENGTH / 3));
                $start = $space !== false && $space < $before ? $space + 1 : $before;
            }
        }
        $excerpt = ($start ? '…' : '') . Collective_Text::excerpt(mb_substr($text, $start), self::EXCERPT_LENGTH);
        if (! $pattern) { return xnhtmlentities($excerpt); }
        $html = '';
        foreach (preg_split($pattern, $excerpt, -1, PREG_SPLIT_DELIM_CAPTURE) as $i => $part) { $html .= $i % 2 ? '<mark>' . xnhtmlentities($part) . '</mark>' : xnhtmlentities($part); }
        return $html;
    }

    private static function capitalized($text) {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }
}

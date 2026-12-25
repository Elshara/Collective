<?php
/**
 * Gives pages short addresses that say what they are about, which both people and search engines prefer:
 *
 *   /forum/topic/show?id=512                   is shown as  /forum/512-best-tomatoes-for-shade
 *   /group/cooks/forum/topic/show?id=513       is shown as  /group/cooks/forum/513-sunday-menu
 *   /xn/detail/u_3x0k..., /profiles/profile/show?id=jo   as  /profile/jo
 *
 * The application keeps using its own addresses. They are translated just before a page is sent, with
 * two or three queries for all links together, and translated back when a request arrives. The number
 * decides which page is shown, so links survive a change of the title.
 */
final class Collective_Routes {

    /** Pages about one object: widget, controller and action => what comes before the number, and the type of the object. */
    private const DETAILS = array(
        'photo/photo/show' => array('', 'Photo'),
        'photo/album/show' => array('album/', 'Album'),
        'video/video/show' => array('', 'Video'),
        'forum/topic/show' => array('', 'Topic'),
        'events/event/show' => array('', 'Event'),
        'page/page/show' => array('', 'Page'),
        'profiles/blog/show' => array('blog/', 'BlogPost'));

    /** Other pages with a short address. A tab with the same name, which the owner may add, goes first. */
    private const PAGES = array(
        'blog' => 'profiles/blog/list',
        'members' => 'profiles/friend/list',
        'invite' => 'main/invitation/new',
        'search' => 'main/search/search',
        'activity' => 'activity/log/list',
        'sign-in' => 'main/authorization/signIn',
        'sign-up' => 'main/authorization/signUp',
        'unsubscribe' => 'main/optout/index',
        'terms' => 'main/authorization/termsOfService',
        'privacy' => 'main/authorization/privacyPolicy');

    /** Pages whose title must not become part of the address, because strangers may see the address. */
    private const HIDDEN = array('visibility' => array('friends', 'me'), 'approved' => array('N'), 'publishStatus' => array('draft', 'queued'));

    // From the address to the page -----------------------------------------------------------------

    /**
     * Returns the page for the parts of a path, or null if it is an ordinary /widget/controller/action.
     *
     * @param string[] $parts
     * @return array|null  widgetName, controllerName, actionName; the object's ID is put into $_GET
     */
    public static function parse(array $parts): ?array {
        $first = $parts[0] ?? '';
        if ($first === '') { return null; }
        if (! W_Cache::hasWidget($first)) {
            if ($first === 'friends' && isset($parts[1])) { return self::route('profiles/friend/list', array('user' => $parts[1])); }
            if ($first === 'blog' && isset($parts[1])) { return preg_match('/^(\d+)(?:-|$)/', $parts[1], $match) ? self::route('profiles/blog/show', array('id' => Collective_Content::toId($match[1]))) : null; }
            return count($parts) === 1 && isset(self::PAGES[$first]) ? self::route(self::PAGES[$first]) : null;
        }
        $root = W_Cache::getWidget($first)->root;
        if (count($parts) === 1 && isset(self::PAGES[$first]) && strtok(self::PAGES[$first], '/') === $root) { return self::route(self::PAGES[$first]); }
        foreach (self::DETAILS as $page => list($prefix)) {
            if (strtok($page, '/') !== $root) { continue; }
            $rest = implode('/', array_slice($parts, 1));
            if ($prefix !== '' && strncmp($rest, $prefix, strlen($prefix)) !== 0) { continue; }
            if (preg_match('@^(\d+)(?:-[^/]*)?$@', substr($rest, strlen($prefix)), $match)) {
                return array('widgetName' => $first) + self::route($page, array('id' => Collective_Content::toId($match[1])));
            }
        }
        return null;
    }

    private static function route(string $page, array $parameters = array()): array {
        foreach ($parameters as $name => $value) { $_GET[$name] = $_REQUEST[$name] = $value; }
        list($widget, $controller, $action) = explode('/', $page);
        return array('widgetName' => $widget, 'controllerName' => $controller, 'actionName' => $action);
    }

    // From the page to the address -----------------------------------------------------------------

    /**
     * Returns the path of the page about an object, or null if it has none of its own.
     *
     * @param XN_Content|W_Content $content
     */
    public static function pathOf($content): ?string {
        $attributes = array();
        foreach (array('groupId', 'url', 'noteKey', 'mozzle', 'profileAddress', 'visibility', 'approved', 'publishStatus') as $name) { $attributes[$name] = (string) $content->my->$name; }
        $groupUrl = '';
        if ($attributes['groupId'] !== '') { $groupUrl = self::groupUrls(array($attributes['groupId']))[Collective_Content::toNumber($attributes['groupId'])] ?? ''; }
        return self::compose(Collective_Content::toNumber($content->id), (string) $content->type, (string) $content->title, $attributes, $groupUrl);
    }

    private static function compose(int $number, string $type, string $title, array $attributes, string $groupUrl): ?string {
        switch ($type) {
            case 'User': return '/profile/' . rawurlencode(($attributes['profileAddress'] ?? '') !== '' ? $attributes['profileAddress'] : $title);
            case 'Group': return ($attributes['url'] ?? '') === '' ? null : '/group/' . rawurlencode($attributes['url']);
            case 'Note': return preg_match('@[|?#/%.]@', $attributes['noteKey'] ?? '.') ? null : '/' . self::widget($attributes, 'notes') . '/' . rawurlencode($attributes['noteKey']);
        }
        foreach (self::DETAILS as $page => list($prefix, $pageType)) {
            if ($type !== $pageType) { continue; }
            $slug = Collective_Text::slug(mb_substr($title, 0, 150)); // the database's copy of long titles is cut there
            foreach (self::HIDDEN as $name => $values) {
                if (in_array($attributes[$name] ?? '', $values, true)) { $slug = ''; }
            }
            // Blog posts are at /blog/5-title unless the owner has a tab with that name
            $start = $type === 'BlogPost' && ! W_Cache::hasWidget('blog') ? '/' : '/' . self::widget($attributes, strtok($page, '/')) . '/';
            return ($groupUrl === '' ? '' : '/group/' . rawurlencode($groupUrl)) . $start . $prefix . $number . ($slug === '' ? '' : "-$slug");
        }
        return null;
    }

    private static function widget(array $attributes, string $default): string {
        $directory = $attributes['mozzle'] ?? '';
        return $directory !== '' && W_Cache::hasWidget($directory) ? $directory : $default;
    }

    /** @return string[]  the last part of each group's address, by the number of the group */
    private static function groupUrls(array $ids): array {
        static $urls = array();
        $missing = array_diff(array_unique(array_filter(array_map(array('Collective_Content', 'toNumber'), $ids))), array_keys($urls));
        if ($missing) {
            $urls += array_fill_keys($missing, '');
            foreach (self::attributes($missing, array('url')) as $number => $attributes) { $urls[$number] = $attributes['url']; }
        }
        return $urls;
    }

    /** @return array  values of the given attributes, by the number of the object and name */
    private static function attributes(array $numbers, array $names): array {
        $found = array();
        foreach (array_chunk(array_values($numbers), 300) as $chunk) {
            $rows = Collective_Db::all('SELECT content_id, name, text_key FROM {content_attribute} WHERE content_id IN (' . Collective_Db::marks($chunk) . ') AND name IN (' . Collective_Db::marks($names) . ')',
                    array_merge($chunk, $names));
            foreach ($rows as $row) { $found[$row['content_id']][$row['name']] = (string) $row['text_key']; }
        }
        return $found;
    }

    // Links in finished pages ----------------------------------------------------------------------

    /**
     * Replaces the application's own addresses in the links of a page or feed by the short ones.
     *
     * Only links are changed. Values that scripts work with keep the original address, which works as well.
     */
    public static function shortenLinks(string $output): string {
        if (strpos($output, '/xn/detail/') === false && strpos($output, '/show?') === false && ! preg_match('@/(?:list|index|new|signIn|signUp|show)\b@', $output)) { return $output; }
        if ($output[0] !== '<') { return $output; } // JSON and the like
        $pattern = '@(\shref=(["\'])|<link>|<url>|<loc>)(' . preg_quote(Collective_Request::origin(), '@') . ')?(/(?!/)[^"\'<>\s]*)(?=\2|</)@';
        if (! preg_match_all($pattern, $output, $matches)) { return $output; }
        $new = self::shorten(array_unique($matches[4]));
        if (! $new) { return $output; }
        return preg_replace_callback($pattern, static fn ($match) => isset($new[$match[4]]) ? $match[1] . $match[3] . $new[$match[4]] : $match[0], $output) ?? $output;
    }

    /** Returns the short form of an address of this network, or the address itself. */
    public static function shortenOne(string $url): string {
        $origin = Collective_Request::origin();
        $path = strncmp($url, "$origin/", strlen($origin) + 1) === 0 ? substr($url, strlen($origin)) : $url;
        $new = self::shorten(array(htmlspecialchars($path, ENT_QUOTES)));
        return $new ? ($path === $url ? '' : $origin) . html_entity_decode(reset($new), ENT_QUOTES, 'UTF-8') : $url;
    }

    /**
     * @param string[] $addresses  paths with their query, as written in HTML
     * @return string[]  the short form of those that have one, also as HTML
     */
    private static function shorten(array $addresses): array {
        $wanted = $names = $new = array();
        foreach ($addresses as $address) {
            $parts = explode('#', html_entity_decode($address, ENT_QUOTES, 'UTF-8'), 2);
            $anchor = isset($parts[1]) ? '#' . $parts[1] : '';
            $parts = explode('?', $parts[0], 2);
            parse_str($parts[1] ?? '', $query);
            $path = $parts[0];
            if (preg_match('@^/xn/detail/([uf])_([^/]+)/?$@', $path, $match)) {
                $name = rawurldecode($match[2]);
                $names[mb_strtolower($name)] = $name;
                $wanted[$address] = array($match[1], $name, $query, $anchor);
            } elseif (preg_match('@^/xn/detail/(c?\d+)$@', $path, $match)) {
                $wanted[$address] = array('content', Collective_Content::toId(ltrim($match[1], 'c')), $query, $anchor);
            } elseif (preg_match('@^(?:/group/[^/]+)?/(\w+)/(\w+)/show$@', $path, $match) && isset($query['id']) && is_string($query['id']) && W_Cache::hasWidget($match[1])
                    && isset(self::DETAILS[W_Cache::getWidget($match[1])->root . "/$match[2]/show"]) && Collective_Content::toNumber($query['id'])) {
                $id = Collective_Content::toId(Collective_Content::toNumber($query['id']));
                unset($query['id'], $query['groupId'], $query['groupUrl']);
                $wanted[$address] = array('content', $id, $query, $anchor);
            } elseif (($short = self::shortenPage($path, $query)) !== null) {
                $new[$address] = htmlspecialchars($short . $anchor, ENT_QUOTES);
            }
        }
        if (! $wanted) { return $new; }
        $paths = self::pathsOf(array_column(array_filter($wanted, static fn ($entry) => $entry[0] === 'content'), 1));
        $profiles = self::profileAddresses($names);
        foreach ($wanted as $address => list($kind, $key, $query, $anchor)) {
            if ($kind === 'content') { $path = $paths[$key] ?? null; }
            else { $path = isset($profiles[mb_strtolower($key)]) ? ($kind === 'u' ? '/profile/' : '/friends/') . rawurlencode($profiles[mb_strtolower($key)]) : null; }
            if ($path !== null) { $new[$address] = htmlspecialchars($path . ($query ? '?' . http_build_query($query, '', '&') : '') . $anchor, ENT_QUOTES); }
        }
        return $new;
    }

    /** Shortens the address of a page that is not about one object. */
    private static function shortenPage(string $path, array $query): ?string {
        static $short = null;
        if ($short === null) {
            $short = array();
            foreach (self::PAGES as $name => $page) {
                if (W_Cache::hasWidget($name) && $page !== "$name/index/index" ) { continue; }
                $short["/$page"] = "/$name";
            }
            if (isset($short['/profiles/friend/list'])) { $short += array('/profiles/friend' => '/members', '/profiles/members' => '/members', '/profiles/members/' => '/members', '/profiles/members/index' => '/members'); }
            foreach (W_Cache::allWidgets() as $widget) {
                $directory = $widget->dir === 'main' ? '' : $widget->dir;
                $short += array("/$widget->dir/index/index" => "/$directory", "/$widget->dir/index" => "/$directory", "/$widget->dir/" => "/$directory");
            }
        }
        if (! isset($short[$path])) { return null; }
        $path = $short[$path];
        if ($path === '/members' && isset($query['user']) && is_string($query['user']) && $query['user'] !== '') {
            $path = '/friends/' . rawurlencode($query['user']);
            unset($query['user']);
        }
        return $path . ($query ? '?' . http_build_query($query, '', '&') : '');
    }

    /** @return string[]  path of the page about each object that has one, by ID */
    public static function pathsOf(array $ids): array {
        $numbers = array_values(array_unique(array_filter(array_map(array('Collective_Content', 'toNumber'), $ids))));
        if (! $numbers) { return array(); }
        $attributes = self::attributes($numbers, array('groupId', 'url', 'noteKey', 'mozzle', 'profileAddress', 'visibility', 'approved', 'publishStatus'));
        $groupUrls = self::groupUrls(array_column($attributes, 'groupId'));
        $paths = array();
        foreach (array_chunk($numbers, 300) as $chunk) {
            foreach (Collective_Db::all('SELECT id, type, title_key AS title FROM {content} WHERE id IN (' . Collective_Db::marks($chunk) . ')', $chunk) as $row) {
                $own = $attributes[$row['id']] ?? array();
                $path = self::compose((int) $row['id'], $row['type'], (string) $row['title'], $own, $groupUrls[Collective_Content::toNumber($own['groupId'] ?? '')] ?? '');
                if ($path !== null) { $paths[Collective_Content::toId($row['id'])] = $path; }
            }
        }
        return $paths;
    }

    /**
     * @param string[] $names  screen names
     * @return string[]  what follows /profile/ in the address of each member, by lowercase screen name
     */
    public static function profileAddresses(array $names): array {
        $addresses = array();
        foreach (array_chunk(array_values($names), 300) as $chunk) {
            $rows = Collective_Db::all("SELECT c.title_key AS name, a.text_key AS address FROM {content} c LEFT JOIN {content_attribute} a ON a.content_id = c.id AND a.name = 'profileAddress' WHERE c.type = 'User' AND c.title_key IN ("
                    . Collective_Db::marks($chunk) . ')', $chunk);
            foreach ($rows as $row) { $addresses[mb_strtolower($row['name'])] = (string) $row['address'] !== '' ? $row['address'] : $row['name']; }
        }
        return $addresses;
    }
}

<?php
/**
 * Everything that helps search engines, social networks and AI assistants to find and present the network:
 * the elements in <head>, structured data, the sitemap, robots.txt and the web app manifest.
 *
 * A page says what it is about with describe(); see lib/XG_SeoHelper.php. Pages of a private network, and
 * pages without contents of their own such as forms, are never offered to search engines.
 */
final class Collective_Seo {

    /**
     * Pages that search engines may list, and the parameters that belong to their address. A widget is given
     * by the name of its code, e.g., "page" for every tab with pages. All other pages are "noindex".
     */
    private const INDEXABLE = array(
        'index/index/index' => array(),
        'index/authorization/termsOfService' => array(), 'index/authorization/privacyPolicy' => array(),
        'profiles/friend/list' => array('page'), 'profiles/members/index' => array('page'),
        'profiles/profile/show' => array(),
        'profiles/blog/list' => array('user', 'start'), 'profiles/blog/show' => array('page'),
        'forum/index/index' => array('page'), 'forum/topic/list' => array('page'), 'forum/topic/listForCategory' => array('categoryId', 'page'),
        'forum/category/list' => array('page'), 'forum/category/listByTitle' => array('page'), 'forum/topic/show' => array('page'),
        'photo/index/index' => array('page'), 'photo/photo/index' => array('page'), 'photo/photo/list' => array('page'), 'photo/photo/show' => array('page'),
        'photo/album/list' => array('page'), 'photo/album/show' => array('page'),
        'video/index/index' => array('page'), 'video/video/index' => array('page'), 'video/video/list' => array('page'), 'video/video/show' => array('page'),
        'events/index/index' => array('page'), 'events/event/listUpcoming' => array('page'), 'events/event/show' => array(),
        'groups/index/index' => array('page'), 'groups/group/list' => array('page'), 'groups/group/show' => array('page'),
        'notes/index/index' => array(), 'notes/index/show' => array(), 'notes/index/allNotes' => array('page'),
        'page/index/index' => array('page'), 'page/page/list' => array('page'), 'page/page/show' => array('page'),
        'music/index/index' => array(), 'activity/log/list' => array());

    /** @var array  What describe() was told about the page. */
    private static $facts = array();

    /**
     * Says what the current page is about.
     *
     * @param array $facts  path: address without parameters; description: plain text; image: array(url, width, height, alt);
     *         schema: main object of the page for schema.org; pageType: type of the page itself, e.g., ProfilePage;
     *         sections: the lists that the page belongs to, from the largest to the smallest: array(array(name, path), ...); published and modified: Unix times;
     *         author: name; tags: list of texts; video: array(url, type, width, height); openGraphType; isPublic: whether everyone may see the page
     */
    public static function describe(array $facts): void {
        self::$facts = $facts + self::$facts;
    }

    /**
     * Returns the way from the main page to this page, without the page itself. Empty for pages that belong to no list.
     *
     * @return array  arrays of name and path
     */
    public static function trail(): array {
        $sections = self::$facts['sections'] ?? array();
        if (! $sections) { return array(); }
        $trail = array(array(XN_Application::load()->name, '/'));
        foreach ($sections as list($name, $path)) { $trail[] = array($name, Collective_Routes::shortenOne($path)); }
        return $trail;
    }

    /** Says in a sentence what the part of the network that the page belongs to is for. */
    public static function sectionDescription(): string {
        $route = XG_App::getRequestedRoute();
        $root = $route && W_Cache::hasWidget($route['widgetName']) ? W_Cache::getWidget($route['widgetName'])->root : '';
        $texts = array('forum' => 'ABOUT_FORUM_OF_X', 'photo' => 'ABOUT_PHOTOS_OF_X', 'video' => 'ABOUT_VIDEOS_OF_X', 'events' => 'ABOUT_EVENTS_OF_X', 'groups' => 'ABOUT_GROUPS_OF_X', 'profiles' => 'ABOUT_MEMBERS_OF_X');
        $key = $route && $route['controllerName'] === 'blog' ? 'ABOUT_BLOGS_OF_X' : ($texts[$root] ?? null);
        return $key ? xg_text($key, XN_Application::load()->name) : XG_MetatagHelper::networkDescription();
    }

    // What may be listed ---------------------------------------------------------------------------

    /** Returns whether everyone, and therefore also a search engine, may see the contents of the network. */
    public static function isOpen(): bool {
        return XG_App::everythingIsVisible() && XG_App::appIsLaunched() && XN_Application::load()->publishedState === 'Y' && Collective_Settings::get('seo.hidden', 'N') !== 'Y';
    }

    /**
     * Returns the address without unnecessary parameters if search engines may list the page, otherwise null.
     */
    private static function indexablePath(): ?string {
        $route = XG_App::getRequestedRoute();
        if (! $route || http_response_code() >= 400 || (self::$facts['isPublic'] ?? true) === false) { return null; }
        if (! self::isOpen() && ! ($route === array('widgetName' => 'main', 'controllerName' => 'index', 'actionName' => 'index') && XG_App::homepageIsVisible()
                && XG_App::appIsLaunched() && Collective_Settings::get('seo.hidden', 'N') !== 'Y')) { return null; }
        $root = W_Cache::hasWidget($route['widgetName']) ? W_Cache::getWidget($route['widgetName'])->root : '';
        $page = "$root/$route[controllerName]/$route[actionName]";
        if (! isset(self::INDEXABLE[$page])) { return null; }
        // Friends of a member, search results and private feeds have the same address as a list but are something else
        foreach (array('q', 'my', 'tag', 'location', 'preview') as $name) {
            if (isset($_GET[$name]) && $_GET[$name] !== '') { return null; }
        }
        if ($page === 'profiles/friend/list' && ! empty($_GET['user'])) { return null; }
        $path = self::$facts['path'] ?? null;
        if ($path === null) {
            $group = ! empty($_GET['groupUrl']) && is_string($_GET['groupUrl']) ? '/group/' . rawurlencode($_GET['groupUrl']) : '';
            $path = $group . "/$route[widgetName]/$route[controllerName]/$route[actionName]";
            $path = Collective_Routes::shortenOne($path);
        }
        $parameters = array();
        foreach (self::INDEXABLE[$page] as $name) {
            $value = $_GET[$name] ?? '';
            if (is_string($value) && $value !== '' && ! (in_array($name, array('page', 'start'), true) && (int) $value <= ($name === 'page' ? 1 : 0))) { $parameters[$name] = $value; }
        }
        return $path . ($parameters ? '?' . http_build_query($parameters) : '');
    }

    /** Sends browsers and search engines that use an old or incomplete address of this page to the right one. */
    private static function redirectToPath(): void {
        $path = self::$facts['path'] ?? null;
        if ($path === null || ! in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'HEAD'), true) || isset($_GET['xn_out']) || headers_sent()) { return; }
        if (rawurldecode($_SERVER['PATH_INFO']) === rawurldecode($path)) { return; }
        $query = $_GET;
        unset($query['id'], $query['groupUrl'], $query['groupId'], $query['screenName']);
        while (ob_get_level() > 1) { ob_end_clean(); }
        header('Location: ' . Collective_Request::origin() . $path . ($query ? '?' . http_build_query($query) : ''), true, XN_Profile::current()->isLoggedIn() ? 302 : 301);
        exit;
    }

    // Elements of <head> ---------------------------------------------------------------------------

    /**
     * Returns the elements that describe the page to other programs. Ends the request if the page has been
     * asked for with an address that is not its proper one.
     *
     * @param array $page  title: name of the page; siteTitle: the same with the name of the network; description, keywords: plain text; isMainPage
     */
    public static function head(array $page): string {
        self::redirectToPath();
        $facts = self::$facts;
        $origin = Collective_Request::origin();
        $path = self::indexablePath();
        $isListed = $path !== null;
        $app = XN_Application::load();
        $description = (string) ($facts['description'] ?? $page['description'] ?? '');
        $html = '<meta name="robots" content="' . ($isListed ? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' : (self::isOpen() ? 'noindex, follow' : 'noindex, nofollow')) . "\">\n";
        if (! $isListed) { header('X-Robots-Tag: noindex'); }
        if ($description !== '') { $html .= self::meta('name', 'description', $description); }
        if (($page['keywords'] ?? '') !== '') { $html .= self::meta('name', 'keywords', $page['keywords']); }
        $url = $origin . ($path ?? strtok(Collective_Routes::shortenOne($_SERVER['PATH_INFO']), '?'));
        if ($isListed) { $html .= '<link rel="canonical" href="' . self::escape($url) . "\">\n"; }

        // Previews in social networks and messengers
        $image = $facts['image'] ?? self::networkImage();
        $type = $facts['openGraphType'] ?? (! empty($page['isMainPage']) || ! isset($facts['schema']) ? 'website' : 'article');
        $html .= self::meta('property', 'og:site_name', $app->name) . self::meta('property', 'og:type', $type)
                . self::meta('property', 'og:title', ! empty($page['isMainPage']) ? $page['siteTitle'] : $page['title'])
                . self::meta('property', 'og:url', $url) . self::meta('property', 'og:locale', str_replace('-', '_', XG_LanguageHelper::code()));
        if ($description !== '') { $html .= self::meta('property', 'og:description', $description); }
        if ($image) {
            $html .= self::meta('property', 'og:image', self::absolute($image['url']));
            if (! empty($image['width']) && ! empty($image['height'])) { $html .= self::meta('property', 'og:image:width', $image['width']) . self::meta('property', 'og:image:height', $image['height']); }
            if (! empty($image['alt'])) { $html .= self::meta('property', 'og:image:alt', $image['alt']); }
        }
        if (! empty($facts['video'])) {
            $html .= self::meta('property', 'og:video', $facts['video']['url']) . self::meta('property', 'og:video:type', $facts['video']['type']);
            if (! empty($facts['video']['width'])) { $html .= self::meta('property', 'og:video:width', $facts['video']['width']) . self::meta('property', 'og:video:height', $facts['video']['height']); }
        }
        if ($type === 'article') {
            if (! empty($facts['published'])) { $html .= self::meta('property', 'article:published_time', gmdate('Y-m-d\TH:i:s\Z', $facts['published'])); }
            if (! empty($facts['modified'])) { $html .= self::meta('property', 'article:modified_time', gmdate('Y-m-d\TH:i:s\Z', $facts['modified'])); }
            foreach (array_slice($facts['tags'] ?? array(), 0, 10) as $tag) { $html .= self::meta('property', 'article:tag', $tag); }
        }
        $html .= self::meta('name', 'twitter:card', $image && empty($image['isSmall']) ? 'summary_large_image' : 'summary');
        $account = ltrim((string) Collective_Settings::get('seo.twitter', ''), '@');
        if ($account !== '') { $html .= self::meta('name', 'twitter:site', "@$account"); }
        if (! empty($facts['author'])) { $html .= self::meta('name', 'author', $facts['author']); }

        // Proof for the webmaster tools of search engines that this is the owner's website
        if (! empty($page['isMainPage'])) {
            foreach (self::VERIFICATIONS as $setting => $name) {
                $code = (string) Collective_Settings::get("seo.$setting", '');
                if ($code !== '') { $html .= self::meta('name', $name, $code); }
            }
        }
        $html .= '<link rel="manifest" href="/site.webmanifest">' . "\n";
        if (self::isOpen()) { $html .= '<link rel="search" type="application/opensearchdescription+xml" title="' . self::escape($app->name) . "\" href=\"/opensearch.xml\">\n"; }
        if ($isListed) { $html .= self::structuredData($page, $url, $description, $image); }
        return $html;
    }

    /** Names of the elements in which search engines look for a verification code, by setting. */
    const VERIFICATIONS = array('google' => 'google-site-verification', 'bing' => 'msvalidate.01', 'yandex' => 'yandex-verification', 'pinterest' => 'p:domain_verify', 'facebook' => 'facebook-domain-verification');

    private static function meta(string $attribute, string $name, $content): string {
        return "<meta $attribute=\"$name\" content=\"" . self::escape((string) $content) . "\">\n";
    }

    private static function escape(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private static function absolute(string $url): string {
        return isset($url[0]) && $url[0] === '/' ? Collective_Request::origin() . $url : $url;
    }

    /** Returns the picture that represents the network as a whole, or null. Social networks do not show SVG. */
    public static function networkImage(): ?array {
        $picture = (string) Collective_Settings::get('seo.image', '');
        if ($picture !== '') { return array('url' => $picture, 'width' => Collective_Settings::get('seo.image_width'), 'height' => Collective_Settings::get('seo.image_height'), 'alt' => XN_Application::load()->name); }
        $icon = self::iconUrl(512);
        return $icon === null ? null : array('url' => $icon, 'alt' => XN_Application::load()->name, 'isSmall' => true);
    }

    /** Returns the address of the owner's icon in the given size, or null if there is none. */
    public static function iconUrl(int $size): ?string {
        $app = XN_Application::load();
        return $app->icon ? $app->iconUrl($size, $size) : null;
    }

    /** Returns the description of the page in the vocabulary of schema.org, which search engines use for rich results. */
    private static function structuredData(array $page, string $url, string $description, ?array $image): string {
        $facts = self::$facts;
        $origin = Collective_Request::origin();
        $app = XN_Application::load();
        $language = XG_LanguageHelper::code();
        $graph = array(
            array('@type' => 'WebSite', '@id' => "$origin/#website", 'url' => "$origin/", 'name' => $app->name, 'description' => (string) XG_MetatagHelper::networkDescription(), 'inLanguage' => $language,
                'publisher' => array('@id' => "$origin/#organization"),
                'potentialAction' => array('@type' => 'SearchAction', 'target' => array('@type' => 'EntryPoint', 'urlTemplate' => "$origin/search?q={search_term_string}"), 'query-input' => 'required name=search_term_string')),
            array('@type' => 'Organization', '@id' => "$origin/#organization", 'name' => $app->name, 'url' => "$origin/", 'logo' => self::iconUrl(512), 'sameAs' => self::lines('seo.same_as')));
        $entry = array('@type' => $facts['pageType'] ?? (empty($page['isMainPage']) && ! isset($facts['schema']) ? 'CollectionPage' : 'WebPage'), '@id' => "$url#webpage", 'url' => $url, 'name' => $page['title'], 'description' => $description,
                'inLanguage' => $language, 'isPartOf' => array('@id' => "$origin/#website"),
                'datePublished' => isset($facts['published']) ? gmdate('c', $facts['published']) : null, 'dateModified' => isset($facts['modified']) ? gmdate('c', $facts['modified']) : null,
                'primaryImageOfPage' => $image && isset($facts['image']) ? array('@type' => 'ImageObject', 'url' => self::absolute($image['url'])) : null);
        if (empty($page['isMainPage'])) {
            $items = array();
            foreach (self::trail() ?: array(array($app->name, '/')) as $i => list($name, $path)) { $items[] = array('@type' => 'ListItem', 'position' => $i + 1, 'name' => $name, 'item' => $origin . $path); }
            $items[] = array('@type' => 'ListItem', 'position' => count($items) + 1, 'name' => $page['title']);
            $entry['breadcrumb'] = array('@id' => "$url#breadcrumb");
            $graph[] = array('@type' => 'BreadcrumbList', '@id' => "$url#breadcrumb", 'itemListElement' => $items);
        }
        if (isset($facts['schema'])) {
            $entry['mainEntity'] = array('@id' => "$url#main");
            $graph[] = $facts['schema'] + array('@id' => "$url#main", 'url' => $url);
        }
        $graph[] = $entry;
        $json = json_encode(array('@context' => 'https://schema.org', '@graph' => self::withoutEmpty($graph)), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
        return "<script type=\"application/ld+json\">$json</script>\n";
    }

    private static function withoutEmpty(array $values): array {
        foreach ($values as $name => $value) {
            if (is_array($value)) { $values[$name] = $value = self::withoutEmpty($value); }
            if ($value === null || $value === '' || $value === array()) { unset($values[$name]); }
        }
        return $values;
    }

    /** @return string[]  the lines of a setting */
    private static function lines(string $setting): array {
        return array_values(array_filter(array_map('trim', explode("\n", (string) Collective_Settings::get($setting, '')))));
    }

    // Files for other programs ---------------------------------------------------------------------

    /** Answers the request if it is for one of the files that search engines and browsers look for. */
    public static function serve(string $path): bool {
        if (! preg_match('@^/(robots\.txt|sitemap(?:-[a-z]+-\d+)?\.xml|site\.webmanifest|opensearch\.xml|icon\.svg|llms\.txt|favicon\.ico|[a-f0-9]{32}\.txt|\.well-known/change-password)$@', $path, $match)) { return false; }
        $isClosed = XG_App::isOffline() && preg_match('/^(sitemap|llms)/', $match[1]);
        if (! $isClosed && self::send($match[1])) {
            header('X-Robots-Tag: noindex');
            header('Cache-Control: public, max-age=3600');
            header_remove('Pragma');
            return true;
        }
        http_response_code($isClosed ? 503 : 404);
        if ($isClosed) { header('Retry-After: 3600'); } // robots should come back
        header('Content-Type: text/plain; charset=utf-8');
        echo $isClosed ? "Offline for a while\n" : "Not found\n";
        return true;
    }

    private static function send(string $name): bool {
        switch ($name) {
            case 'robots.txt': self::sendRobots(); return true;
            case 'site.webmanifest': self::sendManifest(); return true;
            case 'opensearch.xml': self::sendOpenSearch(); return true;
            case 'icon.svg': self::sendIcon(); return true;
            case 'llms.txt': return Collective_Sitemap::sendOverview();
            case '.well-known/change-password': header('Location: ' . Collective_Request::origin() . '/profiles/settings/editPassword', true, 302); return true;
            case 'favicon.ico': header('Location: ' . (self::iconUrl(48) ?? '/icon.svg'), true, 302); return true;
        }
        if (strncmp($name, 'sitemap', 7) === 0) { return Collective_Sitemap::serve($name); }
        if ($name !== Collective_IndexNow::key() . '.txt') { return false; }
        header('Content-Type: text/plain; charset=utf-8');
        echo Collective_IndexNow::key();
        return true;
    }

    /** Draws an icon with the first letter of the network's name, for networks without a picture of their own. */
    private static function sendIcon(): void {
        header('Content-Type: image/svg+xml; charset=utf-8');
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        list($color, $textColor) = Index_AppearanceHelper::barColors();
        $letter = preg_match('/[\p{L}\p{N}]/u', XN_Application::load()->name, $match) ? mb_strtoupper($match[0]) : '•';
        echo '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><rect width="512" height="512" rx="96" fill="', $color, '"/><text x="256" y="256" dy=".36em" text-anchor="middle" font-family="system-ui,-apple-system,Segoe UI,Roboto,Arial,sans-serif" font-weight="700" font-size="300" fill="', $textColor, '">', self::escape($letter), '</text></svg>';
    }

    /** Programs that collect texts to train AI models, as opposed to those that answer a person's question with a link. */
    const TRAINING_ROBOTS = array('GPTBot', 'ClaudeBot', 'anthropic-ai', 'Google-Extended', 'CCBot', 'Applebot-Extended', 'Bytespider', 'meta-externalagent', 'Amazonbot', 'cohere-ai');

    private static function sendRobots(): void {
        header('Content-Type: text/plain; charset=utf-8');
        if (! self::isOpen() && ! XG_App::isOffline()) {
            // Pages say themselves that they must not be listed. A robot has to be able to read that, so only a completely private network is closed here
            echo XG_App::homepageIsVisible() ? "User-agent: *\nDisallow:\n" : "User-agent: *\nDisallow: /\n";
            return;
        }
        if (Collective_Settings::get('seo.ai_training', 'Y') === 'N') { echo 'User-agent: ', implode("\nUser-agent: ", self::TRAINING_ROBOTS), "\nDisallow: /\n\n"; }
        // Forms and lists of search results only cost time; styles, scripts and pictures have to be readable
        echo "User-agent: *\n";
        foreach (array('/search', '/main/search/', '/main/embeddable/', '/main/sharing/', '/main/invitation/', '/invite', '/sign-in', '/sign-up', '/main/authorization/signIn', '/main/authorization/signUp', '/*?*xn_out=', '/*?*target=') as $path) { echo "Disallow: $path\n"; }
        echo "\nSitemap: ", Collective_Request::origin(), "/sitemap.xml\n";
        $extra = trim((string) Collective_Settings::get('seo.robots', ''));
        if ($extra !== '') { echo "\n$extra\n"; }
    }

    /** Lets phones install the network like an app. */
    private static function sendManifest(): void {
        header('Content-Type: application/manifest+json; charset=utf-8');
        $app = XN_Application::load();
        W_Cache::getWidget('main')->includeFileOnce('/lib/helpers/Index_AppearanceHelper.php');
        $icons = array();
        foreach (array(192, 512) as $size) {
            $icon = self::iconUrl($size);
            if ($icon !== null) { $icons[] = array('src' => $icon, 'sizes' => "{$size}x$size"); }
        }
        if (! $icons) { $icons[] = array('src' => '/icon.svg', 'sizes' => 'any', 'type' => 'image/svg+xml'); }
        $isVisible = XG_App::homepageIsVisible();
        echo json_encode(array('id' => '/', 'name' => $app->name, 'short_name' => mb_substr($app->name, 0, 30), 'description' => $isVisible ? XG_MetatagHelper::networkDescription() : '', 'start_url' => '/?source=app', 'scope' => '/', 'display' => 'standalone',
                'lang' => XG_LanguageHelper::code(), 'dir' => XG_LanguageHelper::direction(), 'theme_color' => Index_AppearanceHelper::barColors()[0], 'background_color' => '#ffffff', 'icons' => $icons,
                'shortcuts' => array(array('name' => xg_text('INBOX'), 'url' => '/profiles/message/listInbox'), array('name' => xg_text('SEARCH'), 'url' => '/search'))), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /** Lets browsers search the network from the address bar. */
    private static function sendOpenSearch(): void {
        header('Content-Type: application/opensearchdescription+xml; charset=utf-8');
        $app = XN_Application::load();
        $origin = Collective_Request::origin();
        $icon = self::escape(self::absolute(self::iconUrl(48) ?? '/icon.svg'));
        echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n", '<OpenSearchDescription xmlns="http://a9.com/-/spec/opensearch/1.1/"><ShortName>', self::escape(mb_substr($app->name, 0, 16)), '</ShortName><Description>', self::escape(xg_text('SEARCH') . ': ' . $app->name),
                "</Description><InputEncoding>UTF-8</InputEncoding><Image>$icon</Image><Url type=\"text/html\" template=\"$origin/search?q={searchTerms}\"/></OpenSearchDescription>";
    }

    // Addresses that have changed ------------------------------------------------------------------

    /** Goes to the new address if the requested one has been given up, e.g., after a move from another system. */
    public static function redirectOldAddress(string $path): void {
        if (! in_array($_SERVER['REQUEST_METHOD'] ?? '', array('GET', 'HEAD'), true)) { return; }
        $path = self::redirectKey($path);
        $target = Collective_Db::value('SELECT target FROM {redirect} WHERE path = ?', array($path));
        if (! is_string($target) || $target === '') { return; }
        $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . self::absolute($target) . ($query !== '' && strpos($target, '?') === false ? "?$query" : ''), true, 301);
        exit;
    }

    /** Remembers that a page has moved. An empty target forgets it. */
    public static function setRedirect(string $path, string $target): void {
        $path = self::redirectKey($path);
        Collective_Db::exec('DELETE FROM {redirect} WHERE path = ?', array($path));
        if ($target !== '' && $target !== $path) { Collective_Db::insert('redirect', array('path' => $path, 'target' => $target, 'created' => time())); }
    }

    /** @return string[]  new address by old path */
    public static function redirects(): array {
        return array_column(Collective_Db::all('SELECT path, target FROM {redirect} ORDER BY path LIMIT 5000'), 'target', 'path');
    }

    private static function redirectKey(string $path): string {
        return Collective_Content::key('/' . trim(rawurldecode($path), '/'));
    }
}

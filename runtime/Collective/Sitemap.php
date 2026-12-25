<?php
/**
 * Lists all public pages for search engines, in portions that a small web server can prepare quickly.
 *
 * /sitemap.xml is the list of the portions: /sitemap-topic-1.xml, /sitemap-photo-1.xml and so on.
 */
final class Collective_Sitemap {

    /** Number of pages in one portion. */
    const SIZE = 1000;

    /** Answers a request for sitemap.xml or a portion of it. */
    public static function serve(string $name): bool {
        if (! Collective_Seo::isOpen()) { return false; }
        header('Content-Type: application/xml; charset=utf-8');
        if ($name === 'sitemap.xml') { echo self::cached($name, static fn () => self::index()); return true; }
        if (! preg_match('/^sitemap-([a-z]+)-(\d+)\.xml$/', $name, $match)) { return false; }
        $types = array_combine(array_map('strtolower', XG_SeoHelper::TYPES), XG_SeoHelper::TYPES);
        if ($match[1] !== 'main' && ! isset($types[$match[1]])) { return false; }
        echo self::cached($name, static fn () => $match[1] === 'main' ? self::mainPages() : self::objects($types[$match[1]], max(1, (int) $match[2])));
        return true;
    }

    /** Robots ask often, and the lists take a while. */
    private static function cached(string $name, callable $create): string {
        $xml = XN_Cache::get("seo-$name", 3600);
        if (! is_string($xml)) {
            $xml = $create();
            XN_Cache::put("seo-$name", $xml, array('seo-sitemap'));
        }
        return $xml;
    }

    private static function index(): string {
        $origin = Collective_Request::origin();
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n<sitemapindex xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n<sitemap><loc>$origin/sitemap-main-1.xml</loc></sitemap>\n";
        $counts = Collective_Db::all('SELECT type, COUNT(*) AS number, MAX(created) AS newest FROM {content} WHERE type IN (' . Collective_Db::marks(XG_SeoHelper::TYPES) . ') AND is_private = 0 GROUP BY type', XG_SeoHelper::TYPES);
        foreach ($counts as $row) {
            $parts = (int) ceil($row['number'] / self::SIZE);
            for ($part = 1; $part <= $parts; $part++) {
                $xml .= "<sitemap><loc>$origin/sitemap-" . strtolower($row['type']) . "-$part.xml</loc>" . ($part === $parts ? '<lastmod>' . gmdate('Y-m-d\TH:i:s\Z', (int) $row['newest']) . '</lastmod>' : '') . "</sitemap>\n";
            }
        }
        return $xml . '</sitemapindex>';
    }

    /** Returns the start of each part of the network that is switched on: array(name => path) */
    public static function sections(): array {
        $sections = array(XN_Application::load()->name => '/');
        $names = array('forum' => 'FORUM', 'groups' => 'GROUPS', 'events' => 'EVENTS', 'photo' => 'PHOTOS', 'video' => 'VIDEOS', 'notes' => 'NOTES');
        foreach (XG_ModuleHelper::getEnabledModules() as $module) {
            if (isset($names[$module->root])) { $sections[xg_text($names[$module->root])] = '/' . $module->dir; }
            elseif ($module->root === 'page') { $sections[$module->title] = '/' . $module->dir; }
        }
        $sections[xg_text('BLOGS')] = Collective_Routes::shortenOne('/profiles/blog/list');
        $sections[xg_text('MEMBERS')] = Collective_Routes::shortenOne('/profiles/friend/list');
        return $sections;
    }

    private static function mainPages(): string {
        $paths = array_values(self::sections());
        if (W_Cache::hasWidget('forum')) {
            foreach (Collective_Db::column("SELECT id FROM {content} WHERE type = 'Category' AND is_private = 0 ORDER BY id LIMIT 500") as $id) { $paths[] = "/forum/topic/listForCategory?categoryId=$id"; }
        }
        array_push($paths, Collective_Routes::shortenOne('/main/authorization/termsOfService'), Collective_Routes::shortenOne('/main/authorization/privacyPolicy'));
        $xml = self::start();
        foreach (array_unique($paths) as $path) { $xml .= '<url><loc>' . self::escape(Collective_Request::origin() . $path) . "</loc></url>\n"; }
        return $xml . '</urlset>';
    }

    private static function start(): string {
        return '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1" xmlns:video="http://www.google.com/schemas/sitemap-video/1.1">' . "\n";
    }

    private static function objects(string $type, int $part): string {
        $condition = '';
        $parameters = array($type);
        if ($type === 'User') {
            // Empty profiles, which are mostly those of spammers, do not help the network
            $condition = " AND (EXISTS (SELECT 1 FROM {content} other WHERE other.contributor = c.title_key AND other.type IN ('Topic', 'BlogPost', 'Photo', 'Video', 'Event', 'Comment', 'TopicCommenterLink'))
                    OR EXISTS (SELECT 1 FROM {content_attribute} a WHERE a.content_id = c.id AND a.name = 'thumbnailUrl' AND a.text_key <> ''))";
        }
        $ids = Collective_Db::column("SELECT c.id FROM {content} c WHERE c.type = ? AND c.is_private = 0$condition ORDER BY c.id LIMIT " . self::SIZE . ' OFFSET ' . ($part - 1) * self::SIZE, $parameters);
        $paths = Collective_Routes::pathsOf($ids);
        $origin = Collective_Request::origin();
        $xml = self::start();
        foreach (array_chunk($ids, 200) as $chunk) {
            foreach (Collective_Content::load($chunk) as $content) {
                if (! isset($paths[$content->id]) || ! XG_SeoHelper::isPublic($content)) { continue; }
                $xml .= '<url><loc>' . self::escape($origin . $paths[$content->id]) . '</loc><lastmod>' . gmdate('Y-m-d\TH:i:s\Z', max(XG_SeoHelper::modified($content), strtotime((string) $content->createdDate))) . '</lastmod>';
                $image = in_array($type, array('Photo', 'Video', 'BlogPost', 'Topic', 'Event'), true) ? XG_SeoHelper::image($content) : null;
                if ($image) {
                    $address = $image['url'][0] === '/' ? $origin . $image['url'] : $image['url'];
                    if ($type === 'Video') { $xml .= self::video($content, $address); }
                    else { $xml .= '<image:image><image:loc>' . self::escape($address) . '</image:loc></image:image>'; }
                }
                $xml .= "</url>\n";
            }
        }
        return $xml . '</urlset>';
    }

    private static function video(XN_Content $video, string $picture): string {
        $embed = Collective_Embed::fromCode((string) $video->my->embedCode);
        $file = (string) $video->my->videoAttachmentUrl;
        if (! $embed && $file === '') { return ''; }
        $title = Collective_Text::excerpt(trim((string) $video->title) ?: xg_text('VIDEOS'), 100);
        $text = Collective_Text::excerpt(Collective_Text::fromHtml((string) $video->description), 2000) ?: $title;
        return '<video:video><video:thumbnail_loc>' . self::escape($picture) . '</video:thumbnail_loc><video:title>' . self::escape($title) . '</video:title><video:description>' . self::escape($text) . '</video:description>'
                . ($embed ? '<video:player_loc>' . self::escape($embed->source) . '</video:player_loc>' : '<video:content_loc>' . self::escape($file[0] === '/' ? Collective_Request::origin() . $file : $file) . '</video:content_loc>')
                . ((int) $video->my->duration > 0 ? '<video:duration>' . min(28800, (int) $video->my->duration) . '</video:duration>' : '')
                . '<video:publication_date>' . gmdate('Y-m-d\TH:i:s\Z', strtotime((string) $video->createdDate)) . '</video:publication_date></video:video>';
    }

    private static function escape(string $text): string {
        return htmlspecialchars($text, ENT_QUOTES | ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8');
    }

    /** Answers a request for llms.txt, an overview of the network for AI assistants. */
    public static function sendOverview(): bool {
        if (! Collective_Seo::isOpen()) { return false; }
        header('Content-Type: text/plain; charset=utf-8');
        echo self::cached('llms.txt', static function () {
            $origin = Collective_Request::origin();
            $line = static fn (string $text) => trim(preg_replace('/[\s\[\]]+/u', ' ', $text));
            $text = '# ' . $line(XN_Application::load()->name) . "\n\n> " . $line(XG_MetatagHelper::networkDescription()) . "\n\n## " . xg_text('MAIN') . "\n\n";
            foreach (self::sections() as $name => $path) { $text .= '- [' . $line((string) $name) . "]($origin$path)\n"; }
            foreach (array('Topic' => 'DISCUSSIONS', 'BlogPost' => 'BLOG_POSTS', 'Event' => 'EVENTS', 'Page' => 'PAGES', 'Note' => 'NOTES') as $type => $key) {
                $ids = Collective_Db::column('SELECT id FROM {content} WHERE type = ? AND is_private = 0 ORDER BY created DESC LIMIT 40', array($type));
                $paths = Collective_Routes::pathsOf($ids);
                $entries = '';
                foreach (Collective_Content::load($ids) as $content) {
                    if (! isset($paths[$content->id]) || ! XG_SeoHelper::isPublic($content)) { continue; }
                    $about = XG_MetatagHelper::excerpt((string) $content->description);
                    $entries .= '- [' . $line((string) $content->title) . "]($origin{$paths[$content->id]})" . ($about === '' ? '' : ': ' . $line($about)) . "\n";
                }
                if ($entries !== '') { $text .= "\n## " . xg_text($key) . "\n\n$entries"; }
            }
            return $text;
        });
        return true;
    }
}

<?php
/**
 * Tells search engines about new pages within minutes instead of waiting for their next visit.
 *
 * IndexNow is a common protocol of Bing, Yandex, Seznam, Naver and others; Google relies on the sitemap.
 * Only addresses of pages that everyone may see are sent. The owner can switch it off.
 */
final class Collective_IndexNow {

    const SERVICE = 'https://api.indexnow.org/indexnow';
    /** Wait at least this long between two messages. */
    const INTERVAL = 600;

    /** The network proves with a file of this name that the messages are its own. */
    public static function key(): string {
        return substr(hash('sha256', Collective_Crypto::sign('key', 'indexnow')), 0, 32);
    }

    /**
     * Called after each save of a content object.
     *
     * @param $object XN_Content|array  the object, or several
     */
    public static function noteContent($object): void {
        foreach (is_array($object) ? $object : array($object) as $content) {
            if (! is_object($content) || $content->isPrivate || time() - strtotime((string) $content->createdDate) > 60) { continue; }
            if ($content->type === 'Comment' || ($content->type !== 'User' && in_array($content->type, XG_SeoHelper::TYPES, true))) { self::noteNews(); return; }
        }
    }

    /** Called when somebody has published something. Sees to it that report() is called soon, once for all that is new by then. */
    public static function noteNews(): void {
        $now = time();
        if ((int) Collective_Settings::get('indexnow.planned', 0) > $now - self::INTERVAL * 2 || Collective_Settings::get('seo.indexnow', 'Y') !== 'Y' || ! self::isPublicHost()) { return; }
        Collective_Settings::set('indexnow.planned', $now);
        if (! Collective_Settings::get('indexnow.last')) { Collective_Settings::set('indexnow.last', $now - 60); }
        XG_JobHelper::create(array(array(array('Collective_IndexNow', 'task_report'))), '', self::INTERVAL);
    }

    /** Reports the pages that are new since the last time. */
    public static function task_report(): void {
        $now = time();
        $ids = self::changedObjects((int) Collective_Settings::get('indexnow.last', $now));
        Collective_Settings::set('indexnow.last', $now);
        Collective_Settings::set('indexnow.planned', 0);
        if (! $ids || ! Collective_Seo::isOpen() || ! self::isPublicHost()) { return; }
        $addresses = array();
        $paths = Collective_Routes::pathsOf($ids);
        foreach (Collective_Content::load($ids) as $content) {
            if (isset($paths[$content->id]) && XG_SeoHelper::isPublic($content)) { $addresses[] = Collective_Request::origin() . $paths[$content->id]; }
        }
        if (! $addresses) { return; }
        $key = self::key();
        Collective_Http::fetch(self::SERVICE, array('method' => 'POST', 'timeout' => 10, 'headers' => array('Content-Type' => 'application/json; charset=utf-8'),
                'body' => json_encode(array('host' => Collective_Request::host(), 'key' => $key, 'keyLocation' => Collective_Request::origin() . "/$key.txt", 'urlList' => $addresses), JSON_UNESCAPED_SLASHES)));
    }

    /** @return int[]  IDs of new objects, and of those that have new comments */
    private static function changedObjects(int $since): array {
        $types = array_diff(XG_SeoHelper::TYPES, array('User'));
        $ids = Collective_Db::column('SELECT id FROM {content} WHERE type IN (' . Collective_Db::marks($types) . ') AND created >= ? AND is_private = 0 ORDER BY id DESC LIMIT 500', array_merge(array_values($types), array($since)));
        $commented = Collective_Db::column("SELECT DISTINCT a.text_key FROM {content} c JOIN {content_attribute} a ON a.content_id = c.id AND a.name IN ('attachedTo', 'topicId') WHERE c.type IN ('Comment') AND c.created >= ? LIMIT 500", array($since));
        return array_values(array_unique(array_filter(array_map(array('Collective_Content', 'toNumber'), array_merge($ids, $commented)))));
    }

    /** Whether the network has a real address, unlike one that is being tried out on the owner's computer. */
    private static function isPublicHost(): bool {
        return (bool) preg_match('/^(?!.*(?:localhost|\.(?:local|test|invalid|example|internal)$))[a-z0-9-]+(?:\.[a-z0-9-]+)*\.[a-z]{2,}$/', Collective_Request::host());
    }
}

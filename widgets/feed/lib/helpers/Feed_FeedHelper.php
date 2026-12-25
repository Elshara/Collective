<?php
/**
 * Reads the feeds of other websites for the RSS boxes.
 *
 * Pages never wait for another website: they show what was read last, and a background job reads the feed again when that
 * was some time ago.
 */
class Feed_FeedHelper {

    /** After how many seconds a feed is read again. */
    const MAX_AGE = 1800;

    /** How many entries are kept. */
    const LIMIT = 20;

    /**
     * Returns the entries of a feed that were read last.
     *
     * @return array  title, link, items: list of arrays with title, url, html and time; hasProblem: whether the feed could not be read.
     *         Null if it has never been read.
     */
    public static function get($url) {
        if ((string) $url === '') { return null; }
        $feed = XN_Cache::get(self::key($url));
        $feed = is_array($feed) ? $feed : null;
        if ((! $feed || $feed['time'] < time() - self::MAX_AGE) && ! XN_Cache::get(self::key($url) . '-waiting', 300)) {
            XN_Cache::put(self::key($url) . '-waiting', 1);
            XG_JobHelper::create(array(array(array(__CLASS__, 'task_read'), $url)), __FILE__);
        }
        return $feed;
    }

    /** Reads a feed in the background. */
    public static function task_read($url) {
        self::read($url);
    }

    /** Reads a feed and keeps its entries. If the other website does not answer, the last entries are kept. */
    public static function read($url) {
        $answer = Collective_Http::fetch($url, array('timeout' => 8, 'maxSize' => 3000000));
        $feed = ($answer['status'] ?? 0) === 200 ? self::parse($answer['body'], $url) : null;
        if (! $feed) {
            $feed = XN_Cache::get(self::key($url));
            $feed = array('hasProblem' => true) + (is_array($feed) ? $feed : array('title' => '', 'link' => '', 'items' => array()));
        }
        $feed['time'] = time();
        XN_Cache::put(self::key($url), $feed);
        return $feed;
    }

    /**
     * Takes the entries out of an RSS or Atom feed.
     *
     * @param $xml string
     * @param $url string  the address of the feed
     * @return array  see get(); null if this is not a feed
     */
    public static function parse($xml, $url) {
        require_once dirname(__DIR__) . '/SimplePie/autoloader.php';
        $reader = new \SimplePie\SimplePie();
        $reader->enable_cache(false);
        $reader->set_raw_data($xml);
        if (! $reader->init()) { return null; }
        $text = function ($html) { return trim(html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8')); };
        $address = function ($link) use ($url) {
            $link = Collective_Http::resolve(html_entity_decode((string) $link, ENT_QUOTES | ENT_HTML5, 'UTF-8'), $url);
            return preg_match('@^https?://@i', $link) ? $link : '';
        };
        $items = array();
        foreach ($reader->get_items(0, self::LIMIT) as $item) {
            $title = $text($item->get_title());
            $items[] = array('title' => $title === '' ? $address($item->get_permalink()) : $title, 'url' => $address($item->get_permalink()),
                    'html' => xg_scrub((string) $item->get_description()), 'time' => (int) $item->get_date('U'));
        }
        return array('title' => $text($reader->get_title()), 'link' => $address($reader->get_link()), 'items' => $items, 'hasProblem' => false);
    }

    private static function key($url) {
        return 'feed-' . md5($url);
    }
}

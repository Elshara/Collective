<?php

/**
 * Finds out about videos of other websites, such as YouTube.
 */
class Video_ImportHelper {

    /** Addresses that describe a video in the oEmbed format. The address of the video is appended. */
    private static $services = array(
            'YouTube' => 'https://www.youtube.com/oembed?format=json&url=',
            'Vimeo' => 'https://vimeo.com/api/oembed.json?width=1280&url=',
            'Dailymotion' => 'https://www.dailymotion.com/services/oembed?format=json&url=',
            'TED' => 'https://www.ted.com/services/v1/oembed.json?url=',
            'TikTok' => 'https://www.tiktok.com/oembed?url=',
            'Loom' => 'https://www.loom.com/v1/oembed?url=',
            'Streamable' => 'https://api.streamable.com/oembed.json?url=',
            'SoundCloud' => 'https://soundcloud.com/oembed?format=json&url=',
            'Spotify' => 'https://open.spotify.com/oembed?url=');

    /**
     * Finds the video that an address, or a piece of HTML for embedding, leads to.
     *
     * @param $code string  what a member has pasted
     * @return array  embed - Collective_Embed, or null if the website is not supported; isBlocked - whether the video may not be shown on other websites;
     *         title, description - plain text, possibly empty; picture - data of an image file, or null; duration - in milliseconds, or 0
     */
    public static function find($code) {
        $code = trim(mb_substr((string) $code, 0, 4000));
        // People often leave out the beginning of an address
        if (preg_match('@^[\w-]+(?:\.[\w-]+)+/\S+$@', $code)) { $code = 'https://' . $code; }
        $result = array('embed' => Collective_Embed::fromCode($code), 'isBlocked' => false, 'title' => '', 'description' => '', 'picture' => null, 'duration' => 0);
        $page = null;
        if (! $result['embed'] && preg_match('@^https?://\S+$@i', $code)) {
            // A short address, or a page that shows a video of a supported website
            $page = self::page($code);
            foreach (array('address', 'og:video:secure_url', 'og:video:url', 'og:video', 'twitter:player') as $name) {
                if (! $result['embed'] && ! empty($page[$name])) { $result['embed'] = Collective_Embed::fromUrl($page[$name]); }
            }
        }
        if (! $result['embed']) { return $result; }
        $facts = self::describe($result['embed'], $result['isBlocked']);
        if (! $facts && ! $result['isBlocked']) {
            if (! $page) { $page = self::page($result['embed']->page); }
            $facts = array('title' => $page['og:title'] ?? $page['title'] ?? '', 'description' => $page['og:description'] ?? $page['description'] ?? '', 'thumbnail_url' => $page['og:image:secure_url'] ?? $page['og:image'] ?? '');
        }
        $result['title'] = self::plainText($facts['title'] ?? '', 200);
        $result['description'] = self::plainText($facts['description'] ?? '', 1000);
        if (is_numeric($facts['duration'] ?? null)) { $result['duration'] = (int) ($facts['duration'] * 1000); }
        // Keep the shape of the video
        $width = is_numeric($facts['width'] ?? null) ? $facts['width'] : 0;
        $height = is_numeric($facts['height'] ?? null) ? $facts['height'] : 0;
        if ($width >= 100 && $height >= 100 && $result['embed']->width === 560 && $result['embed']->height === 315) {
            $result['embed']->height = (int) round(560 * $height / $width);
        }
        if (! $result['isBlocked']) { $result['picture'] = self::picture($result['embed'], (string) ($facts['thumbnail_url'] ?? '')); }
        return $result;
    }

    /** Asks the website of a video about it. */
    private static function describe($embed, &$isBlocked) {
        if (! isset(self::$services[$embed->provider])) { return null; }
        $reply = Collective_Http::fetch(self::$services[$embed->provider] . rawurlencode($embed->page), array('timeout' => 6));
        // 401: the owner of the video does not allow other websites to show it. 404: it does not exist, or is private
        $isBlocked = in_array($reply['status'], array(401, 404)) && in_array($embed->provider, array('YouTube', 'Vimeo'));
        $facts = $reply['status'] == 200 ? json_decode($reply['body'], true) : null;
        return is_array($facts) ? array_filter($facts, 'is_scalar') : null;
    }

    /**
     * Reads what a page says about itself.
     *
     * @return array  address - of the page, after redirects; and the contents of the meta elements and the title, by name
     */
    private static function page($url) {
        $reply = Collective_Http::fetch($url, array('timeout' => 6, 'maxSize' => 3000000, 'headers' => array('Accept' => 'text/html', 'Accept-Language' => str_replace('_', '-', XG_LOCALE) . ',en;q=0.5')));
        $facts = array('address' => $reply['url']);
        $html = $reply['body'];
        if (! mb_check_encoding($html, 'UTF-8')) { $html = mb_convert_encoding($html, 'UTF-8', 'Windows-1252'); }
        if (preg_match('@<title[^>]*>([^<]*)</title>@i', $html, $match)) { $facts['title'] = html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
        preg_match_all('@<meta\s(?:[^>"\']|"[^"]*"|\'[^\']*\')*>@i', $html, $tags);
        foreach ($tags[0] as $tag) {
            if (! preg_match('@\s(?:property|name)\s*=\s*["\']?([\w:.-]+)@i', $tag, $name) || ! preg_match('@\scontent\s*=\s*(?:"([^"]*)"|\'([^\']*)\')@i', $tag, $content)) { continue; }
            $name = mb_strtolower($name[1]);
            if (empty($facts[$name]) || $name === 'title') { $facts[$name] = html_entity_decode($content[1] . ($content[2] ?? ''), ENT_QUOTES | ENT_HTML5, 'UTF-8'); }
        }
        return $facts;
    }

    /** Fetches the best picture of a video, so that it need not be loaded from the other website each time. */
    private static function picture($embed, $url) {
        $urls = array();
        // hqdefault.jpg has black bars; the others do not exist for every video
        if ($embed->provider === 'YouTube' && preg_match('@/vi/([\w-]+)/@', (string) $embed->picture, $match)) {
            foreach (array('maxresdefault', 'hq720', 'mqdefault') as $size) { $urls[] = "https://i.ytimg.com/vi/$match[1]/$size.jpg"; }
        }
        foreach (array_filter(array_merge($urls, array($url, $embed->picture))) as $url) {
            $reply = Collective_Http::fetch($url, array('timeout' => 6));
            if ($reply['status'] == 200 && @getimagesizefromstring($reply['body'])) { return $reply['body']; }
        }
        return null;
    }

    private static function plainText($text, $length) {
        return xg_excerpt(trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text))), $length);
    }
}

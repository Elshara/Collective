<?php
/**
 * The owner's settings for search engines and social networks.
 */
class Index_SeoHelper {

    /** Social networks show pictures of this shape without cutting them. */
    const PICTURE_WIDTH = 1200, PICTURE_HEIGHT = 630;

    /**
     * Checks what helps search engines, and what keeps them away.
     *
     * @return array  each entry: whether it is all right, text, address of the page where it can be changed or null
     */
    public static function checks() {
        $main = W_Cache::getWidget('main');
        $app = XN_Application::load();
        $profile = $main->buildUrl('admin', 'appProfile');
        $description = trim((string) $main->config['description']);
        $checks = array(
            array(XG_App::appIsLaunched(), 'NETWORK_IS_LAUNCHED', null),
            array($app->publishedState === 'Y', 'NETWORK_IS_ONLINE', $main->buildUrl('admin', 'manage')),
            array(XG_App::everythingIsVisible(), 'EVERYBODY_CAN_SEE_PAGES', $main->buildUrl('privacy', 'edit')),
            array(Collective_Settings::get('seo.hidden', 'N') !== 'Y', 'SEARCH_ENGINES_ARE_WELCOME', null),
            array(Collective_Request::isSecure(), 'PAGES_ARE_ENCRYPTED', null),
            array(mb_strlen($description) >= 50 && mb_strlen($description) <= 200, 'DESCRIPTION_HAS_GOOD_LENGTH', $profile),
            array((bool) Collective_Seo::iconUrl(64), 'NETWORK_HAS_ICON', $profile),
            array(Collective_Settings::get('seo.image', '') !== '', 'NETWORK_HAS_PICTURE_FOR_PREVIEWS', '#picture'),
            array((bool) array_filter(array_map(function ($name) { return Collective_Settings::get("seo.$name", ''); }, array('google', 'bing'))), 'WEBMASTER_TOOLS_ARE_CONNECTED', '#tools'));
        return array_map(function ($check) { return array($check[0], xg_text($check[1]), $check[0] ? null : $check[2]); }, $checks);
    }

    /** Finds the code in what the owner has copied from a search engine: the code itself or a whole <meta> element. */
    public static function verificationCode($text) {
        $text = trim((string) $text);
        if (preg_match('/\bcontent\s*=\s*(["\'])(.*?)\1/is', $text, $match)) { $text = trim($match[2]); }
        return preg_match('/^[\w.:+=\/-]{1,200}$/', $text) ? $text : '';
    }

    /**
     * Reads a list of moved pages.
     *
     * @param $text string  on each line the old address and, after a space or an arrow, the new one
     * @return array  new address by old path; lines that cannot be read (line number => text)
     */
    public static function parseRedirects($text) {
        $redirects = $bad = array();
        foreach (preg_split('/\r\n?|\n/', (string) $text) as $i => $line) {
            $line = trim($line);
            if ($line === '') { continue; }
            $parts = preg_split('/\s+(?:(?:=>|->|→|>)\s+)?/u', $line);
            $old = parse_url($parts[0], PHP_URL_PATH);
            $new = count($parts) === 2 ? self::target($parts[1]) : null;
            if (! is_string($old) || $old === '' || $old === '/' || $new === null) { $bad[$i + 1] = $line; continue; }
            $redirects['/' . trim(rawurldecode($old), '/')] = $new;
        }
        return array($redirects, $bad);
    }

    /** Returns the address if it is one of the network or of another website, otherwise null. */
    private static function target($address) {
        if (preg_match('@^/(?![/\\\\])\S*$@', $address)) { return $address; }
        return preg_match('@^https?://[^\s/]+\.[^\s/]+(/\S*)?$@i', $address) ? $address : null;
    }

    /**
     * Saves the form.
     *
     * @return string|null  what is wrong, or null
     */
    public static function save($post) {
        list($redirects, $bad) = self::parseRedirects($post['redirects'] ?? '');
        if ($bad) { return xg_text('CANNOT_READ_LINES', implode(', ', array_keys($bad))); }
        $status = (int) ($post['picture:status'] ?? 4);
        if ($status !== 0 && $status !== 4) { return XG_FileHelper::uploadErrorMessage($status); }
        if ($status === 0 && ! XG_FileHelper::isValidImageType('picture')) { return xg_text('PICTURE_TYPE_NOT_SUPPORTED'); }
        if ($status === 0) {
            list($picture) = XG_FileHelper::createUploadedFileObject('picture');
            $size = getimagesizefromstring((string) XN_Request::uploadedFileContents($post['picture']));
            Collective_Settings::set('seo.image', $picture->fileUrl('data'));
            Collective_Settings::set('seo.image_width', $size ? $size[0] : null);
            Collective_Settings::set('seo.image_height', $size ? $size[1] : null);
        } elseif (($post['picture_action'] ?? '') === 'remove') {
            foreach (array('image', 'image_width', 'image_height') as $name) { Collective_Settings::set("seo.$name", null); }
        }

        Collective_Settings::set('seo.hidden', ($post['visible'] ?? 'Y') === 'N' ? 'Y' : 'N');
        foreach (array('ai_training', 'indexnow') as $name) { Collective_Settings::set("seo.$name", ($post[$name] ?? 'Y') === 'N' ? 'N' : 'Y'); }
        foreach (Collective_Seo::VERIFICATIONS as $name => $element) { Collective_Settings::set("seo.$name", self::verificationCode($post[$name] ?? '')); }
        $account = trim((string) ($post['twitter'] ?? ''));
        Collective_Settings::set('seo.twitter', preg_match('@(?:^|/|\@)(\w{1,15})/?$@', $account, $match) ? $match[1] : '');
        $pages = array();
        foreach (preg_split('/\s+/', (string) ($post['same_as'] ?? '')) as $address) {
            if (preg_match('@^https?://[^\s/]+\.[^\s"<>]+$@i', $address)) { $pages[] = $address; }
        }
        Collective_Settings::set('seo.same_as', implode("\n", array_slice(array_unique($pages), 0, 30)));
        // Only lines that a robot understands
        preg_match_all('/^\h*((?:(?:user-agent|disallow|allow|crawl-delay|sitemap)\h*:|#).*?)\h*$/im', (string) ($post['robots'] ?? ''), $lines);
        Collective_Settings::set('seo.robots', mb_substr(implode("\n", array_map('trim', $lines[1])), 0, 5000));

        foreach (array_diff_key(Collective_Seo::redirects(), $redirects) as $old => $new) { Collective_Seo::setRedirect($old, ''); }
        foreach ($redirects as $old => $new) { Collective_Seo::setRedirect($old, $new); }
        return null;
    }
}

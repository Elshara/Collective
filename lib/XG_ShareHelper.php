<?php

/**
 * Helps people to pass on the pages of the network: to friends, or through other services.
 *
 * The links are ordinary links. No code of the other services is loaded, so that they learn nothing about visitors who
 * do not use them.
 */
class XG_ShareHelper {

    /**
     * Services, with the address of the page on which something is posted.
     * {url}, {title}, {text} (title and address) and {image} are replaced. The last one is needed only by services for pictures.
     */
    private static $services = array(
            'Facebook' => 'https://www.facebook.com/sharer/sharer.php?u={url}',
            'WhatsApp' => 'https://wa.me/?text={text}',
            'X' => 'https://x.com/intent/post?text={title}&url={url}',
            'LinkedIn' => 'https://www.linkedin.com/sharing/share-offsite/?url={url}',
            'Reddit' => 'https://www.reddit.com/submit?url={url}&title={title}',
            'Bluesky' => 'https://bsky.app/intent/compose?text={text}',
            'Threads' => 'https://www.threads.net/intent/post?text={text}',
            'Telegram' => 'https://t.me/share/url?url={url}&text={title}',
            'Pinterest' => 'https://www.pinterest.com/pin/create/button/?url={url}&media={image}&description={title}',
            'Tumblr' => 'https://www.tumblr.com/widgets/share/tool?canonicalUrl={url}&title={title}');

    /**
     * Returns the links to the services.
     *
     * @param $url string  address of the page; null if a script is to fill in what is in braces
     * @param $title string  plain text
     * @param $imageUrl string  address of the picture on the page, if there is one
     * @return array  name of the service => address
     */
    public static function links($url = null, $title = '', $imageUrl = null) {
        if (is_null($url)) { return array_diff_key(self::$services, array('Pinterest' => 1)); }
        $url = xg_absolute_url(Collective_Routes::shortenOne($url));
        $values = array('{url}' => $url, '{title}' => $title, '{text}' => trim("$title $url"), '{image}' => $imageUrl ? xg_absolute_url($imageUrl) : '');
        $links = array();
        foreach (self::$services as $name => $address) {
            if ($values['{image}'] === '' && mb_strpos($address, '{image}') !== false) { continue; }
            $links[$name] = strtr($address, array_map('rawurlencode', $values));
        }
        return $links;
    }

    /**
     * Returns the "Share" menu of a page.
     *
     * @param $url string  address of the page
     * @param $title string  plain text
     * @param $options array  id - content ID of what the page is about, for sending it to friends; image - address of its picture
     * @return string  HTML
     */
    public static function menu($url, $title, $options = array()) {
        $url = xg_absolute_url(Collective_Routes::shortenOne($url));
        $title = trim((string) $title);
        $items = array();
        if (! empty($options['id'])) {
            $items[] = '<a class="share" href="' . xnhtmlentities(W_Cache::getWidget('main')->buildUrl('sharing', 'share', array('id' => $options['id']))) . '" rel="nofollow">' . xg_html('SEND_TO_FRIENDS') . '</a>';
        }
        $items[] = '<button type="button" data-copy-text="' . xnhtmlentities($url) . '" data-copied="' . xg_html('COPIED') . '">' . xg_html('COPY_LINK') . '</button>';
        // Only members can open the pages of a private network
        if (! XG_App::appIsPrivate()) {
            foreach (self::links($url, $title, $options['image'] ?? null) as $name => $address) {
                $items[] = '<a href="' . xnhtmlentities($address) . '" target="_blank" rel="noopener nofollow">' . $name . '</a>';
            }
            $items[] = '<a href="mailto:?subject=' . rawurlencode($title) . '&amp;body=' . rawurlencode($url) . '" rel="nofollow">' . xg_html('EMAIL') . '</a>';
            // page.js shows it where the browser has a dialog for sharing
            $items[] = '<button type="button" data-share="' . xnhtmlentities($url) . '" data-title="' . xnhtmlentities($title) . '" hidden>' . xg_html('OTHER_APPS') . '</button>';
        }
        return '<details class="xg_menu xg_share"><summary class="desc share">' . xg_html('SHARE') . '</summary><ul><li>' . implode('</li><li>', $items) . '</li></ul></details>';
    }

}

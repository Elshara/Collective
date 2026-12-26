<?php
namespace Collective;

/**
 * Returns the address of the picture that stands for a text: the first one in it, or that of its first video.
 *
 *     Markup::picture('<p>Look:</p><img src="/files/x/a.png?a=1&amp;b=2" alt="">')  →  '/files/x/a.png?a=1&b=2'
 *     Markup::picture('<video src="/files/a.mp4" poster="/files/a.jpg"></video><img src="/files/b.png">')  →  '/files/b.png'
 *     Markup::picture('<video src="/files/a.mp4" poster="/files/a.jpg"></video>')  →  '/files/a.jpg'
 *     Markup::picture('<iframe src="https://www.youtube.com/embed/dQw4w9WgXcQ"></iframe>')  →  '/embed-picture?of=' . rawurlencode('https://www.youtube.com/watch?v=dQw4w9WgXcQ')
 *     Markup::picture('<p>Nothing to see</p>')  →  ''
 */
return function (string $html): string {
    if (preg_match('/<img\b[^>]*?\ssrc="([^"]+)"/i', $html, $match) || preg_match('/<video\b[^>]*?\sposter="([^"]+)"/i', $html, $match)) { return html_entity_decode($match[1], ENT_QUOTES | ENT_HTML5); }
    preg_match_all('/<iframe\b[^>]*?\ssrc="([^"]+)"/i', $html, $match);
    foreach ($match[1] as $address) {
        $embed = Embed::fromUrl(html_entity_decode($address, ENT_QUOTES | ENT_HTML5));
        // Our server fetches it, so that the other website does not see who looks at our pages
        if ($embed?->picture) { return '/embed-picture?of=' . rawurlencode($embed->page); }
    }
    return '';
};

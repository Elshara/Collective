<?php
namespace Collective;

/**
 * Makes ordinary HTML of a text as WordPress keeps it: paragraphs of blank lines, and the words in square brackets that
 * stand for pictures, sounds and videos. $media: numbers of pictures => [address, caption].
 *
 *     $text = Formats::get('wordpress')->part('text');
 *     $text("One\nline\n\n<h2>Head</h2>\n\nTwo")  →  "<p>One<br>line</p>\n<h2>Head</h2>\n<p>Two</p>"
 *     $text('[caption id="a" width="5"]<img src="/a.png"> Red [rose][/caption]')  →  '<figure><img src="/a.png"><figcaption>Red [rose]</figcaption></figure>'
 *     $text('[gallery ids="7,8"]', [7 => ['/a.png', 'A'], 8 => ['/b.png', '']])  →  '<figure><img src="/a.png" alt="A"></figure><figure><img src="/b.png" alt=""></figure>'
 *     $text("<!-- wp:paragraph -->\n<p>A</p>\n<!-- /wp:paragraph -->")  →  '<p>A</p>'
 *     $text('[audio mp3="/a.mp3"][/audio][et_pb_row a="b"]Text[/et_pb_row]')  →  "<p><audio controls src=\"/a.mp3\"></audio>Text</p>"
 */
return function (string $text, array $media = []): string {
    $isMarked = str_contains($text, '<!-- wp:');
    $text = trim(preg_replace('/<!--(?!more).*?-->/s', '', str_replace("\r\n", "\n", $text)));
    $facts = static function (string $text): array { preg_match_all('/([\w-]+)\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|(\S+))/', $text, $found, PREG_SET_ORDER); $facts = []; foreach ($found as $one) { $facts[$one[1]] = html_entity_decode(end($one), ENT_QUOTES | ENT_HTML5, 'UTF-8'); } return $facts; };
    $text = preg_replace_callback('~\[caption([^\]]*)\]\s*((?:<a\b[^>]*>\s*)?<img\b[^>]*>(?:\s*</a>)?)(.*?)\[/caption\]~is', static fn ($match) => '<figure>' . $match[2] . (trim($match[3]) === '' ? '' : '<figcaption>' . trim($match[3]) . '</figcaption>') . '</figure>', $text);
    $text = preg_replace_callback('~\[gallery([^\]]*)\]~i', static function ($match) use ($facts, $media) {
        $html = '';
        foreach (explode(',', $facts($match[1])['ids'] ?? '') as $id) { if ($one = $media[(int) $id] ?? null) { $html .= '<figure><img src="' . htmlspecialchars($one[0]) . '" alt="' . htmlspecialchars($one[1]) . '"></figure>'; } }
        return $html;
    }, $text);
    $text = preg_replace_callback('~\[(audio|video)([^\]]*)\](?:\s*\[/\1\])?~i', static function ($match) use ($facts) {
        $has = $facts($match[2]);
        $source = $has['src'] ?? $has['mp4'] ?? $has['webm'] ?? $has['mp3'] ?? $has['m4a'] ?? $has['ogg'] ?? $has['wav'] ?? '';
        return $source === '' ? '' : '<' . strtolower($match[1]) . ' controls src="' . htmlspecialchars($source) . '"></' . strtolower($match[1]) . '>';
    }, $text);
    $text = preg_replace('~\[embed[^\]]*\](.*?)\[/embed\]~is', "\n\n$1\n\n", $text);
    $text = preg_replace_callback('~\[(code|sourcecode)[^\]]*\](.*?)\[/\1\]~is', static fn ($match) => '<pre><code>' . htmlspecialchars(html_entity_decode(trim($match[2]), ENT_QUOTES | ENT_HTML5, 'UTF-8')) . '</code></pre>', $text);
    // Words of plugins that arrange things: what is between them stays
    $text = preg_replace('~\[/?[a-z]+(?:[_-][a-z0-9_-]+)(?:\s[^\]]*)?\]~i', '', $text);
    if ($isMarked || preg_match('/<p[\s>]/i', $text)) { return trim(preg_replace("/\n{2,}/", "\n", $text)); }
    $blocks = '/^<\/?(?:p|div|h[1-6]|ul|ol|li|dl|table|t[rhdb]|figure|figcaption|blockquote|pre|hr|iframe|section|article|details|form|address)\b/i';
    $html = [];
    foreach (preg_split('/\n\s*\n/', $text) as $part) { $part = trim($part); if ($part !== '') { $html[] = preg_match($blocks, $part) ? $part : '<p>' . str_replace("\n", '<br>', $part) . '</p>'; } }
    return implode("\n", $html);
};

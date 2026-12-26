<?php
namespace Collective;

/**
 * Writes a frame with something from another website, or with a program that somebody has written. Known websites are shown
 * with their player; of others, only a link remains, unless the person may show any website.
 *
 *     $of = fn ($has, $inner = '') => Markup::frame($has, $inner, false);
 *     $of(['src' => '/files/a.mp4'])  →  '<video src="/files/a.mp4" controls preload="metadata"></video>'
 *     $of(['src' => 'https://unknown.example/x?a=1'])  →  '<p><a href="https://unknown.example/x?a=1" rel="nofollow ugc">unknown.example/x</a></p>'
 *     $of(['src' => 'javascript:alert(1)'])  →  ''
 *     Person::current(ada());
 *     $of(['srcdoc' => '<b>x</b><script>go()</script>', 'title' => 'Clock', 'height' => '200', 'onload' => 'x'])  →  '<iframe class="program" title="Clock" height="200" srcdoc="&lt;b&gt;x&lt;/b&gt;&lt;script&gt;go()&lt;/script&gt;"></iframe>'
 */
return function (array $has, string $inner = '', bool $isTrusted = false): string {
    $person = Person::current();
    $size = static fn ($name) => preg_match('/^\s*(\d{2,4})(?:px)?\s*$/', $has[$name] ?? '', $match) ? (int) $match[1] : null;
    $write = static fn (array $attributes) => '<iframe' . implode('', array_map(static fn ($name, $value) => $value === null ? '' : ($value === true ? " $name" : " $name=\"" . htmlspecialchars((string) $value, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8') . '"'), array_keys($attributes), $attributes)) . '></iframe>';
    $title = trim($has['title'] ?? '');
    if (trim($has['srcdoc'] ?? '') !== '') {
        if (! $person->may('run_programs')) { return Markup::clean($has['srcdoc'], $isTrusted); }
        return $write(['class' => 'program', 'title' => $title !== '' ? $title : t('Program'), 'width' => $size('width'), 'height' => $size('height'), 'srcdoc' => $has['srcdoc']]);
    }
    if ($embed = Embed::fromElement('iframe', $has, $inner)) { return $write(['class' => 'embed', 'src' => $embed->source, 'title' => $title !== '' ? $title : $embed->provider, 'width' => $embed->width, 'height' => $embed->height, 'loading' => 'lazy', 'allowfullscreen' => true]); }
    $address = \Collective_Html::address(trim($has['src'] ?? $has['data'] ?? ''), ['http', 'https']);
    if ($address === '' || $address === 'about:blank') { return $inner === '' ? '' : Markup::clean($inner, $isTrusted); }
    if (preg_match('/\.(mp4|webm|ogv|mov|mp3|ogg|oga|wav|m4a|flac|mid)(\?|$)/i', $address, $match)) { return Markup::clean('<' . (preg_match('/^(mp4|webm|ogv|mov)$/i', $match[1]) ? 'video' : 'audio') . ' src="' . htmlspecialchars($address) . '">', $isTrusted); }
    if (\Collective_Html::isForeign($address) && str_starts_with(strtolower($address), 'https:') && $person->may('embed_anything')) { return $write(['class' => 'embed', 'src' => $address, 'title' => $title !== '' ? $title : parse_url($address, PHP_URL_HOST), 'width' => $size('width'), 'height' => $size('height'), 'loading' => 'lazy', 'allowfullscreen' => true]); }
    return Markup::clean('<p><a href="' . htmlspecialchars($address) . '">' . htmlspecialchars($title !== '' ? $title : preg_replace('@^https?://(www\.)?|[?#].*$@i', '', $address)) . '</a></p>', $isTrusted);
};

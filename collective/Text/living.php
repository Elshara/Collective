<?php
namespace Collective;

/**
 * Turns names and tags in a text into links: @ada leads to her page, #roses to everything about roses. Texts inside of
 * links and code stay as they are.
 *
 *     ada();
 *     Text::living('<p>Ask @ada about #roses</p>')  →  '<p>Ask <a href="/@ada" class="mention">@ada</a> about <a href="/tag/roses" rel="tag">#roses</a></p>'
 *     Text::living('<code>#include</code> <a href="/x#y">#1</a> &#39;')  →  '<code>#include</code> <a href="/x#y">#1</a> &#39;'
 *     Text::living('me@ada.example')  →  'me@ada.example'
 */
return function (string $html): string {
    if (! str_contains($html, '@') && ! str_contains($html, '#')) { return $html; }
    $inside = 0;
    $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $n => $part) {
        if ($part === '') { continue; }
        if ($part[0] === '<') { if (preg_match('@^<(/?)(a|code|pre|script|style|button|textarea|select|datalist|svg|math)\b@i', $part, $match)) { $inside = max(0, $inside + ($match[1] === '/' ? -1 : 1)); } continue; }
        if ($inside) { continue; }
        $part = preg_replace_callback('/(?<![\w\/&#@.])@([\p{L}\p{N}_][\p{L}\p{N}_.-]*(?:@[\w.-]+\.\w{2,})?)/u', static function ($match) {
            $name = rtrim($match[1], '.-');
            return Idea::called('person', $name) ? '<a href="/@' . rawurlencode($name) . "\" class=\"mention\">@$name</a>" . substr($match[1], strlen($name)) : $match[0];
        }, $part) ?? $part;
        $parts[$n] = preg_replace_callback('/(?<![\w\/&#])#([\p{L}\p{N}_]*[\p{L}_][\p{L}\p{N}_]*)/u', static fn ($match) => '<a href="/tag/' . rawurlencode(mb_strtolower($match[1])) . "\" rel=\"tag\">#$match[1]</a>", $part) ?? $part;
    }
    return implode('', $parts);
};

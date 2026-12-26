<?php
namespace Collective;

/**
 * Replaces the names of emoji between colons, in a text or in HTML. Program code stays as it is.
 *
 *     Markup::emoji('Hello :smile:, 10:30:00 and :nothing:')  →  'Hello 😄, 10:30:00 and :nothing:'
 *     Markup::emoji(':+1: :heart:')  →  '👍 ❤️'
 *     Markup::emoji('<p title=":heart:">:heart: <code>:heart:</code></p>')  →  '<p title=":heart:">❤️ <code>:heart:</code></p>'
 */
return function (string $text): string {
    if (substr_count($text, ':') < 2) { return $text; }
    static $names = null;
    $replace = static fn (string $part): string => preg_replace_callback('/(?<![\w:]):([a-z0-9_+-]{2,40}):(?![\w:])/', static function ($match) use (&$names) {
        if ($names === null) {
            $names = [];
            preg_match_all('/^(\S+) ([^|\n]+)/m', (string) file_get_contents(ROOT . '/Scripts/Data/emoji.js'), $lines, PREG_SET_ORDER);
            foreach ($lines as [, $emoji, $list]) { if ($emoji !== '#' && $emoji !== '//') { $names += array_fill_keys(explode(' ', trim($list)), $emoji); } }
        }
        return $names[$match[1]] ?? $match[0];
    }, $part) ?? $part;
    $depth = 0;
    $parts = preg_split('/(<[^>]*>)/', $text, -1, PREG_SPLIT_DELIM_CAPTURE);
    foreach ($parts as $n => $part) {
        if ($n % 2 === 0) { if ($depth === 0) { $parts[$n] = $replace($part); } continue; }
        if (preg_match('/^<(\/?)(?:code|pre|kbd|samp|style|script|math|svg|textarea)\b/i', $part, $match) && ! str_ends_with($part, '/>')) { $depth = max(0, $depth + ($match[1] === '' ? 1 : -1)); }
    }
    return implode('', $parts);
};

<?php
namespace Collective;

/**
 * Replaces the names of emoji between colons.
 *
 *     Markup::emoji('Hello :smile:, 10:30:00 and :nothing:')  →  'Hello 😄, 10:30:00 and :nothing:'
 *     Markup::emoji(':+1: :heart:')  →  '👍 ❤️'
 */
return function (string $text): string {
    if (substr_count($text, ':') < 2) { return $text; }
    static $names = null;
    return preg_replace_callback('/(?<![\w:]):([a-z0-9_+-]{2,40}):(?![\w:])/', static function ($match) use (&$names) {
        if ($names === null) {
            $names = [];
            preg_match_all('/^(\S+) ([^|\n]+)/m', (string) file_get_contents(ROOT . '/Scripts/Data/emoji.js'), $lines, PREG_SET_ORDER);
            foreach ($lines as [, $emoji, $list]) { if ($emoji !== '#' && $emoji !== '//') { $names += array_fill_keys(explode(' ', trim($list)), $emoji); } }
        }
        return $names[$match[1]] ?? $match[0];
    }, $text);
};

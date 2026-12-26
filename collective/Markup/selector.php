<?php
namespace Collective;

/**
 * Checks for which elements a rule is meant, and keeps it inside of its text. Names and classes get the sign that they have
 * in the text. What stands in brackets may not look outside: a rule could find out something about the page otherwise.
 *
 *     Markup::selector('ul > li:nth-child(2n + 1):not(.done, :last-child)', '#x')  →  '#x ul > li:nth-child(2n + 1):not(.t-done, :last-child)'
 *     Markup::selector('html, body.dark p, #top::first-letter', '#x')  →  '#x,#x.t-dark p,#x #t-top::first-letter'
 *     Markup::selector('figure:has(> img)', '#x')  →  '#x figure:has(> img)'
 *     [Markup::selector(':not(body p)', '#x'), Markup::selector(':is(:root:has(a)) p', '#x'), Markup::selector('a{}', '#x')]  →  ['', '', '']
 *     [Markup::selector('& > b', '', true), Markup::selector('b', '', true), Markup::selector('p &', '', true)]  →  ['& > b', 'b', '']
 */
return function (string $selector, string $place = '', bool $isInside = false): string {
    $selector = trim(preg_replace('/\s+/', ' ', $selector));
    if ($selector === '' || strlen($selector) > 1000 || preg_match('/[<{};@\\\\]/', $selector)) { return ''; }
    static $classes = null;
    $classes ??= array_flip(Elements::get('any')->classes);
    $check = static function (string $text, bool $isAlone) use (&$check): bool {
        // Nothing but one simple part is allowed in the brackets, except in :has(), which looks inside anyway
        for ($at = 0; preg_match('/(:{1,2}[\w-]+)?\(/', $text, $match, PREG_OFFSET_CAPTURE, $at);) {
            $start = $match[0][1] + strlen($match[0][0]);
            for ($end = $start, $depth = 1; $depth > 0 && $end < strlen($text); $end++) { $depth += ['(' => 1, ')' => -1][$text[$end]] ?? 0; }
            $inner = trim(substr($text, $start, $end - $start - 1));
            $name = ltrim(strtolower($match[1][0] ?? ''), ':');
            if ($name === 'has') { if ($isAlone || ! $check($inner, false)) { return false; } }
            elseif (in_array($name, ['is', 'where', 'not', 'cue', 'slotted', 'part'], true)) { if (preg_match('/[>+~]|(?<!,) (?!,)|:has\(|:root|\b(html|body)\b/i', preg_replace(['/\s*,\s*/', '/"[^"]*"|\'[^\']*\'/'], [',', ''], $inner)) || ! $check($inner, true)) { return false; } }
            elseif (str_starts_with($name, 'nth-')) { if (! preg_match('/^(even|odd|[-+\dn ]+)$/i', $inner)) { return false; } }
            elseif (! in_array($name, ['lang', 'dir', 'state', 'highlight', 'active-view-transition-type'], true) || ! preg_match('/^[\w\s,"\'*-]*$/', $inner)) { return false; }
            $at = $end;
        }
        return true;
    };
    $kept = [];
    foreach (preg_split('/,(?![^(\[]*[)\]])/', $selector) as $one) {
        $one = trim($one);
        if ($one === '' || ! $check($one, false)) { return ''; }
        if (str_contains(substr($one, 1), '&') || str_contains($one, '&') && ! $isInside) { return ''; }
        $one = preg_replace_callback('/("[^"]*"|\'[^\']*\'|\[[^\]]*\])|([.#])(-?[\p{L}_][\p{L}\p{N}_-]*)/u', static fn ($match) => ($match[1] ?? '') !== '' ? $match[1] : $match[2] . ($match[2] === '.' && isset($classes[$match[3]]) || preg_match('/^t\d*-/', $match[3]) ? '' : 't-') . $match[3], $one);
        if ($isInside) { if (preg_match('/^(html|body|:root)\b/i', $one)) { return ''; } $kept[] = $one; continue; }
        // The text itself stands for the whole page
        $isAll = false;
        while (preg_match('/^(html|body|:root|:host|:scope)(?![\w-])\s*/i', $one, $match)) { $isAll = true; $rest = substr($one, strlen($match[0])); if ($rest !== '' && str_ends_with($match[0], ' ') && ! preg_match('/^(html|body)\b/i', $rest)) { $one = " $rest"; break; } $one = $rest; }
        $one = preg_replace('/^ ?> ?(body|html)\b/i', '', $one);
        if ($place === '') { $kept[] = $isAll ? ($one === '' ? ':scope' : (in_array($one[0], [' ', '>'], true) ? ltrim($one) : ":scope$one")) : $one; continue; }
        $kept[] = $isAll ? $place . $one : (preg_match('/^[>+~]/', $one) ? "$place $one" : "$place $one");
    }
    return implode(',', $kept);
};

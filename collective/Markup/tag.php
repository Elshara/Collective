<?php
namespace Collective;

/**
 * Reads the tag at a place in HTML in the way browsers do. Returns its name, whether it is an end, its attributes and the
 * place after it, or null if there is no whole tag.
 *
 *     Markup::tag('x<A HREF=/roses title="A &amp; B" open>y', 1)  →  ['a', false, ['href' => '/roses', 'title' => 'A & B', 'open' => ''], 39]
 *     Markup::tag('</p >', 0)  →  ['p', true, [], 5]
 *     Markup::tag('< b', 0)  →  null
 */
return function (string $html, int $at): ?array {
    if (! preg_match('@\G<(/?)([a-z][^\s/>]*)@i', $html, $match, 0, $at)) { return null; }
    $name = strtolower($match[2]);
    $at += strlen($match[0]);
    $length = strlen($html);
    $attributes = [];
    while (true) {
        $at += strspn($html, " \t\r\n\f/", $at);
        if ($at >= $length) { return null; }
        if ($html[$at] === '>') { return [$name, $match[1] !== '', $attributes, $at + 1]; }
        $size = 1 + strcspn($html, " \t\r\n\f/>=", $at + 1);
        $attribute = strtolower(substr($html, $at, $size));
        $at += $size;
        $next = $at + strspn($html, " \t\r\n\f", $at);
        $value = '';
        if ($next < $length && $html[$next] === '=') {
            $at = $next + 1;
            $at += strspn($html, " \t\r\n\f", $at);
            if ($at >= $length) { return null; }
            $quote = $html[$at];
            if ($quote === '"' || $quote === "'") {
                $end = strpos($html, $quote, $at + 1);
                if ($end === false) { return null; }
                $value = substr($html, $at + 1, $end - $at - 1);
                $at = $end + 1;
            } else {
                $size = strcspn($html, " \t\r\n\f>", $at);
                $value = substr($html, $at, $size);
                $at += $size;
            }
        }
        $attributes[$attribute] ??= html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
};

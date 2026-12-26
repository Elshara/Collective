<?php
namespace Collective;

/**
 * Returns what is inside an element whose contents are not looked at, and the place after its end.
 *
 *     Markup::inside('<script>a<b</SCRIPT >c', 'script', 8)  →  ['a<b', 21]
 *     Markup::inside('<xmp>a', 'xmp', 5)  →  ['a', 6]
 */
return function (string $html, string $name, int $at): array {
    if (! preg_match('@</' . preg_quote($name, '@') . '(?=[\s/>])[^>]*(?:>|$)@i', $html, $match, PREG_OFFSET_CAPTURE, $at)) { return [substr($html, $at), strlen($html)]; }
    return [substr($html, $at, $match[0][1] - $at), $match[0][1] + strlen($match[0][0])];
};

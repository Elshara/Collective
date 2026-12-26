<?php
namespace Collective;

/**
 * Gives every heading the level that fits the place where it stands. The parts of a page are written without knowing where
 * they will be used: a card has a title, a list has one, a text has chapters. Here they are put into one order. Whoever
 * goes from heading to heading, and every search engine, then gets a table of contents without gaps. The level says where a
 * heading stands, not how large it is: styles must not depend on it.
 *
 *     Page::outline('<main><h1>Roses</h1><article><h3 class="big">Red</h3></article></main>')  →  '<main><h1>Roses</h1><article><h2 class="big">Red</h2></article></main>'
 *     Page::outline('<main><h1>A</h1><article><h2>B</h2><div class="prose"><h2>C</h2></div></article><article><h2>D</h2></article></main>')  →  '<main><h1>A</h1><article><h2>B</h2><div class="prose"><h3 data-as="2">C</h3></div></article><article><h2>D</h2></article></main>'
 *     Page::outline('<nav><h2>Ways</h2></nav><main><h1>A</h1></main><aside><h4>More</h4></aside>')  →  '<nav><h2>Ways</h2></nav><main><h1>A</h1></main><aside><h2>More</h2></aside>'
 *
 * The main heading of a page can stand in a part of it. Everything else is below.
 *
 *     Page::outline('<main><section><h1>A</h1></section><div><section><h3>B</h3></section></div></main>')  →  '<main><section><h1>A</h1></section><div><section><h2>B</h2></section></div></main>'
 *     Page::outline('<main><section><h2>B</h2></section><section><h1>A</h1></section></main>')  →  '<main><section><h2>B</h2></section><section><h1>A</h1></section></main>'
 *
 * An answer in the entry of another answer stands below it.
 *
 *     Page::outline('<ol><li><article><h3>Ada</h3></article><ol><li><article><h3>Ben</h3></article></li></ol></li></ol>')  →  '<ol><li><article><h2>Ada</h2></article><ol><li><article><h3>Ben</h3></article></li></ol></li></ol>'
 */
return function (string $html): string {
    // Each part knows the level of the heading above it, and the headings that are open in it: [as written, as given]
    $parts = [['', 1, []]];
    $given = [];
    // A division has no order of its own: it belongs to the part around it
    $around = static function () use (&$parts): int { for ($at = array_key_last($parts); $parts[$at] === null; $at--); return $at; };
    return preg_replace_callback('~<(/?)(article|section|aside|nav|main|dialog|li|div|h[1-6])\b([^>]*)>~i', static function (array $match) use (&$parts, &$given, $around): string {
        [$all, $isEnd, $name, $more] = $match;
        $name = strtolower($name);
        if ($name[0] === 'h') {
            if ($isEnd !== '') { return '</h' . (array_pop($given) ?? $name[1]) . '>'; }
            $at = $around();
            $level = (int) $name[1];
            while ($parts[$at][2] && end($parts[$at][2])[0] >= $level) { array_pop($parts[$at][2]); }
            $is = min(6, ($parts[$at][2] ? end($parts[$at][2])[1] : $parts[$at][1]) + 1);
            // Only what is meant to be the main heading of the page can become it
            if ($level > 1) { $is = max(2, $is); }
            $parts[$at][2][] = [$level, $is];
            $given[] = $is;
            // In a text it goes on looking the way it was written
            return "<h$is" . ($parts[$at][0] === 'div' && $is !== $level ? " data-as=\"$level\"" : '') . "$more>";
        }
        if ($isEnd === '') {
            if ($name === 'div' && ! preg_match('~\bclass="(?:[^"]*\s)?prose\b~', $more)) { $parts[] = null; return $all; }
            $above = $parts[$around()];
            $parts[] = [$name, $name === 'main' ? 0 : ($above[2] ? end($above[2])[1] : $above[1]), []];
        } elseif (count($parts) > 1 && ($part = array_pop($parts)) && $part[2]) {
            // What follows in the same entry belongs to its heading, and what follows on a page to that of the page
            $at = $around();
            $first = $part[2][0][1];
            if (! $parts[$at][2] && ($parts[$at][0] === 'li' || $parts[$at][0] === 'main' && $first === 1)) { $parts[$at][2][] = [0, $first]; }
        }
        return $all;
    }, $html) ?? $html;
};

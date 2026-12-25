<?php
namespace Collective;

/**
 * Makes HTML of a list in Markdown that starts in the given line. Returns it, and the last line that belongs to it.
 *
 *     preg_match('/^( {0,3})([-*+]|(\d{1,9})[.)])(\s+|$)/', '3. one', $match); $state = (object) ['links' => [], 'notes' => [], 'used' => []];
 *     Markup::items(['3. one', '4. two', '', 'text'], 0, $match, $state)  →  ["<ol start=\"3\">\n<li>one</li>\n<li>two</li>\n</ol>", 2]
 */
return function (array $lines, int $i, array $start, object $state): array {
    $isOrdered = isset($start[3]) && $start[3] !== '';
    $count = count($lines);
    $items = [];
    $current = null;
    $width = 0;
    $isLoose = $wasEmpty = false;
    for (; $i < $count; $i++) {
        $line = $lines[$i];
        if (trim($line) === '') { $wasEmpty = true; if ($current !== null) { $current[] = ''; } continue; }
        $depth = strspn($line, ' ');
        if ($current !== null && $depth >= $width) { if ($wasEmpty && trim(implode('', $current)) !== '') { $isLoose = $isLoose || preg_match('/^\s*\S/', substr($line, $width)) && ! preg_match('/^\s*([-*+]|\d+[.)])\s/', $line); } $current[] = substr($line, $width); $wasEmpty = false; continue; }
        if (preg_match('/^( *)([-*+]|(\d{1,9})[.)])(\s+|$)/', $line, $match) && $depth < 4 + strlen($start[1]) && (($match[3] ?? '') !== '') === $isOrdered && ! preg_match('/^ {0,3}([-*_])(?:\s*\1){2,}\s*$/', $line)) {
            if ($current !== null) { $items[] = $current; if ($wasEmpty) { $isLoose = true; } }
            $width = strlen($match[1]) + strlen($match[2]) + (strlen($match[4]) > 4 || $match[4] === '' ? 1 : strlen($match[4]));
            $current = [(string) substr($line, $width)];
            $wasEmpty = false;
            continue;
        }
        if ($wasEmpty || preg_match('/^ {0,3}(?:#{1,6}\s|>|```|~~~|[-*+]\s|\d+[.)]\s)/', $line)) { break; }
        $current[] = ltrim($line); // a paragraph goes on without being indented
    }
    if ($current !== null) { $items[] = $current; }
    $html = '';
    $hasBoxes = false;
    foreach ($items as $item) {
        $box = '';
        if (preg_match('/^\[([ xX])\]\s+/', $item[0], $match)) { $hasBoxes = true; $box = '<input type="checkbox"' . ($match[1] === ' ' ? '' : ' checked') . ' disabled> '; $item[0] = substr($item[0], strlen($match[0])); }
        $html .= '<li>' . $box . Markup::blocks($item, $state, ! $isLoose) . "</li>\n";
    }
    $tag = $isOrdered ? 'ol' : 'ul';
    $first = $isOrdered && (int) $start[3] !== 1 ? ' start="' . (int) $start[3] . '"' : '';
    return ["<$tag$first" . ($hasBoxes ? ' class="checklist"' : '') . ">\n$html</$tag>", $i - 1];
};

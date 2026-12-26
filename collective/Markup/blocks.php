<?php
namespace Collective;

/**
 * Makes HTML of the lines of a Markdown text: headings, lists, quotes, tables, code and paragraphs.
 *
 *     $state = (object) ['links' => [], 'notes' => [], 'used' => []];
 *     Markup::blocks(['> wise', '> words'], $state)  →  "<blockquote>\n<p>wise\nwords</p>\n</blockquote>"
 *     Markup::blocks(['| a | b |', '|---|:-:|', '| 1 | 2 |'], $state)  →  "<table>\n<thead><tr><th>a</th><th style=\"text-align:center\">b</th></tr></thead>\n<tbody><tr><td>1</td><td style=\"text-align:center\">2</td></tr></tbody>\n</table>"
 *     Markup::blocks(['Title', '====='], $state)  →  '<h1>Title</h1>'
 *     Markup::blocks(['* * *'], $state)  →  '<hr>'
 *     Markup::blocks(['Rose', ': A flower'], $state)  →  '<dl><dt>Rose</dt><dd>A flower</dd></dl>'
 *     Markup::blocks(['> [!TIP]', '> Water'], $state)  →  "<aside class=\"box tip\">\n<p>Water</p>\n</aside>"
 *     Markup::blocks(['::: details More', 'x', ':::'], $state)  →  "<details>\n<summary>More</summary>\n<p>x</p>\n</details>"
 *     str_starts_with(Markup::blocks(['$$', 'x', '$$'], $state), '<math display="block">')  →  true
 */
return function (array $lines, object $state, bool $isTight = false): string {
    $html = [];
    $count = count($lines);
    for ($i = 0; $i < $count; $i++) {
        $line = $lines[$i];
        if (trim($line) === '') { continue; }
        // ``` code ```
        if (preg_match('/^( {0,3})(`{3,}|~{3,})\s*([^`]*)$/', $line, $match)) {
            $code = [];
            for ($i++; $i < $count && ! preg_match('/^ {0,3}' . $match[2][0] . '{' . strlen($match[2]) . ',}\s*$/', $lines[$i]); $i++) { $code[] = preg_replace('/^ {0,' . strlen($match[1]) . '}/', '', $lines[$i]); }
            $language = preg_replace('/[^\w+#.-].*$/s', '', trim($match[3]));
            $html[] = '<pre><code' . ($language === '' ? '' : ' class="language-' . htmlspecialchars($language) . '"') . '>' . htmlspecialchars(implode("\n", $code), ENT_NOQUOTES) . '</code></pre>';
            continue;
        }
        if (preg_match('/^ {4}/', $line)) {
            $code = [];
            for (; $i < $count && (preg_match('/^ {4}/', $lines[$i]) || trim($lines[$i]) === ''); $i++) { $code[] = substr($lines[$i], 4); }
            $i--;
            $html[] = '<pre><code>' . htmlspecialchars(rtrim(implode("\n", $code)), ENT_NOQUOTES) . '</code></pre>';
            continue;
        }
        // $$ formula $$
        if (preg_match('/^ {0,3}\$\$(.*)$/', $line, $match)) {
            $source = $match[1];
            while (! preg_match('/^(.*?)\$\$\s*$/s', $source, $match) && ++$i < $count) { $source .= "\n" . $lines[$i]; }
            $html[] = Markup::maths(trim($match[1] ?? $source, " \n"), true);
            continue;
        }
        // ::: name title ... ::: are boxes, folded texts and columns
        if (preg_match('/^ {0,3}(:{3,})\s*([\w-]+)\s*(.*)$/', $line, $match)) {
            $inner = [];
            for ($i++, $depth = 1; $i < $count; $i++) { if (preg_match('/^ {0,3}:{3,}\s*$/', $lines[$i])) { if (--$depth === 0) { break; } } elseif (preg_match('/^ {0,3}:{3,}\s*[\w-]/', $lines[$i])) { $depth++; } $inner[] = $lines[$i]; }
            $name = strtolower($match[2]);
            $title = trim($match[3]) === '' ? '' : Markup::inline(trim($match[3]), $state);
            $box = ['tip' => 'tip', 'hint' => 'tip', 'info' => 'info', 'note' => 'info', 'important' => 'info', 'warn' => 'warn', 'warning' => 'warn', 'danger' => 'danger', 'caution' => 'danger'][$name] ?? null;
            $made = Markup::blocks($inner, $state);
            if ($name === 'details' || $name === 'spoiler') { $html[] = "<details>\n<summary>" . ($title === '' ? htmlspecialchars(t('Show more')) : $title) . "</summary>\n$made\n</details>"; }
            elseif ($box) { $html[] = "<aside class=\"box $box\">\n" . ($title === '' ? '' : "<p><strong>$title</strong></p>\n") . "$made\n</aside>"; }
            else { $html[] = '<div class="' . htmlspecialchars($name . ($title === '' ? '' : ' ' . strip_tags($title))) . "\">\n$made\n</div>"; }
            continue;
        }
        if (preg_match('/^ {0,3}(#{1,6})(?:\s+(.*?))?(?:\s+#+)?\s*$/', $line, $match)) { $level = strlen($match[1]); $html[] = "<h$level>" . Markup::inline($match[2] ?? '', $state) . "</h$level>"; continue; }
        if (preg_match('/^ {0,3}([-*_])(?:\s*\1){2,}\s*$/', $line)) { $html[] = '<hr>'; continue; }
        if (preg_match('/^ {0,3}>/', $line)) {
            $inner = [];
            for (; $i < $count && trim($lines[$i]) !== '' && (preg_match('/^ {0,3}>/', $lines[$i]) || $inner && ! preg_match('/^ {0,3}([-*+]|\d+[.)]|#{1,6})\s/', $lines[$i])); $i++) { $inner[] = preg_replace('/^ {0,3}> ?/', '', $lines[$i]); }
            $i--;
            if (preg_match('/^\[!(TIP|NOTE|INFO|IMPORTANT|WARNING|CAUTION|DANGER)\]\s*$/i', $inner[0] ?? '', $match)) {
                $box = ['TIP' => 'tip', 'WARNING' => 'warn', 'CAUTION' => 'danger', 'DANGER' => 'danger'][strtoupper($match[1])] ?? 'info';
                $html[] = "<aside class=\"box $box\">\n" . Markup::blocks(array_slice($inner, 1), $state) . "\n</aside>";
                continue;
            }
            $html[] = "<blockquote>\n" . Markup::blocks($inner, $state) . "\n</blockquote>";
            continue;
        }
        if (preg_match('/^( {0,3})([-*+]|(\d{1,9})[.)])(\s+|$)/', $line, $match)) {
            [$list, $i] = Markup::items($lines, $i, $match, $state);
            $html[] = $list;
            continue;
        }
        if (str_contains($line, '|') && isset($lines[$i + 1]) && preg_match('/^\s*\|?\s*:?-+:?\s*(\|\s*:?-+:?\s*)*\|?\s*$/', $lines[$i + 1]) && str_contains($lines[$i + 1], '-')) {
            $cells = static fn ($row) => array_map('trim', preg_split('/(?<!\\\\)\|/', preg_replace('/^\s*\||(?<!\\\\)\|\s*$/', '', $row)));
            $ways = array_map(static fn ($cell) => $cell[0] === ':' ? (substr($cell, -1) === ':' && strlen($cell) > 1 ? 'center' : 'left') : (substr($cell, -1) === ':' ? 'right' : ''), $cells($lines[$i + 1]));
            $row = static function ($row, $tag) use ($cells, $ways, $state) {
                $made = '';
                $parts = $cells($row);
                foreach ($ways as $n => $way) { $made .= "<$tag" . ($way === '' ? '' : " style=\"text-align:$way\"") . '>' . Markup::inline(str_replace('\|', '|', $parts[$n] ?? ''), $state) . "</$tag>"; }
                return "<tr>$made</tr>";
            };
            $head = $row($line, 'th');
            $body = '';
            for ($i += 2; $i < $count && trim($lines[$i]) !== '' && str_contains($lines[$i], '|'); $i++) { $body .= $row($lines[$i], 'td'); }
            $i--;
            $html[] = "<table>\n<thead>$head</thead>\n<tbody>$body</tbody>\n</table>";
            continue;
        }
        // HTML stays as it is, up to the next empty line
        if (preg_match('@^ {0,3}<(?:!--|/?([a-z][a-z0-9]*)\b)@i', $line, $match) && (! isset($match[1]) || ($element = Elements::find(strtolower($match[1]))) && ($element->isBlock || $element->isFrame || $element->parts || $element->keeps || in_array($element->name, ['picture', 'map', 'figcaption', 'summary', 'legend', 'tr', 'td', 'th', 'li', 'dt', 'dd', 'thead', 'tbody', 'tfoot', 'caption'], true)))) {
            $raw = [];
            for (; $i < $count && trim($lines[$i]) !== ''; $i++) { $raw[] = $lines[$i]; }
            $html[] = implode("\n", $raw);
            continue;
        }
        // Everything else is a paragraph, or a heading if it is underlined, or terms and what they mean
        $text = [];
        $isHeading = 0;
        for (; $i < $count && trim($lines[$i]) !== ''; $i++) {
            if ($text && preg_match('/^ {0,3}(=+|-+)\s*$/', $lines[$i], $match)) { $isHeading = $match[1][0] === '=' ? 1 : 2; $i++; break; }
            if ($text && preg_match('/^ {0,3}(?:#{1,6}\s|>|```|~~~|(?:[-*+]|1[.)])\s+\S|([-*_])(?:\s*\1){2,}\s*$)/', $lines[$i])) { break; }
            if (count($text) > 0 && preg_match('/^:\s+/', $lines[$i])) { break; }
            $text[] = $lines[$i];
        }
        if ($i < $count && preg_match('/^:\s+/', $lines[$i])) {
            $made = '';
            foreach ($text as $term) { $made .= '<dt>' . Markup::inline(trim($term), $state) . '</dt>'; }
            for (; $i < $count && preg_match('/^:\s+(.*)$/', $lines[$i], $match); $i++) { $made .= '<dd>' . Markup::inline($match[1], $state) . '</dd>'; }
            $i--;
            $html[] = "<dl>$made</dl>";
            continue;
        }
        $i--;
        $inline = Markup::inline(implode("\n", array_map(static fn ($one) => ltrim($one), $text)), $state);
        if ($isHeading) { $html[] = "<h$isHeading>$inline</h$isHeading>"; } else { $html[] = $isTight ? $inline : "<p>$inline</p>"; }
    }
    return implode("\n", $html);
};

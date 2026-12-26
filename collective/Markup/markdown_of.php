<?php
namespace Collective;

/**
 * Writes parts of HTML in Markdown. What Markdown has no sign for stays as HTML, which is allowed there.
 *
 *     $of = fn ($html) => Markup::markdown_of(Markup::tree($html));
 *     $of('<h2>A</h2><p>one <em>two </em>three<br>four</p><hr>')  →  "## A\n\none *two* three\\\nfour\n\n---"
 *     $of('<ul><li>one</li><li>two<ol start="3"><li>three</li></ol></li></ul>')  →  "- one\n- two\n  3. three"
 *     $of('<blockquote><p>a</p><p>b</p></blockquote>')  →  "> a\n>\n> b"
 *     $of('<pre><code class="language-php">$a &lt; 1;</code></pre>')  →  "```php\n\$a < 1;\n```"
 *     $of('<table><thead><tr><th>a</th><th style="text-align:right">b</th></tr></thead><tbody><tr><td>1</td><td>2|3</td></tr></tbody></table>')  →  "| a | b |\n| --- | --: |\n| 1 | 2\\|3 |"
 *     $of('<p>2 * 3 [x] <a href="/r" title="T">link</a> <img src="/r.png" alt="A"> <kbd>Ctrl</kbd> a_b</p>')  →  '2 \* 3 \[x\] [link](/r "T") ![A](/r.png) <kbd>Ctrl</kbd> a_b'
 *     $of('<aside class="box tip"><p>Water.</p></aside><p class="lead">x</p>')  →  "> [!TIP]\n> Water.\n\n<p class=\"lead\">x</p>"
 *     $of('<details><summary>More</summary><p>a</p></details>')  →  "<details>\n<summary>More</summary>\n\na\n\n</details>"
 *     $of('<ul class="checklist"><li><input type="checkbox" checked disabled> a</li><li><input type="checkbox" disabled> b</li></ul>')  →  "- [x] a\n- [ ] b"
 */
return function (array $nodes, bool $isTight = false): string {
    $raw = static fn ($node) => trim(preg_replace('/\n\s*\n/', "\n", Markup::untree([$node])));
    $has = static fn ($node, ...$allowed) => (bool) array_diff(array_keys($node->has), $allowed);
    $isBlock = static fn ($node) => is_object($node) && ($node->name === 'li' || $node->name === 'iframe' || Elements::find($node->name)?->isBlock);
    $inline = static function (array $nodes) use (&$inline, $raw, $has): string {
        $text = '';
        foreach ($nodes as $node) {
            if (is_string($node)) {
                $part = preg_replace('/[ \t\r\n]+/', ' ', $node);
                $part = preg_replace(['/([\\\\`*\[\]<$^])/', '/(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/u', '/~(?=~)|(?<=~)~|=(?==)|(?<==)=|\|(?=\|)|(?<=\|)\|/', '/&(?=#?\w+;)/'], ['\\\\$1', '\\_', '\\\\$0', '&amp;'], $part);
                $text .= $part;
                continue;
            }
            $sign = Elements::find($node->name)?->markdown;
            $inner = $node->name === 'code' ? implode('', array_map(static fn ($one) => is_string($one) ? $one : Markup::untree([$one]), $node->in)) : $inline($node->in);
            if ($node->name === 'br') { $text .= "\\\n"; }
            elseif ($node->name === 'code' && ! $node->has && $inner !== '') { preg_match_all('/`+/', $inner, $marks); $mark = str_repeat('`', $marks[0] ? max(array_map('strlen', $marks[0])) + 1 : 1); $text .= $mark . (strlen($mark) > 1 ? " $inner " : $inner) . $mark; }
            elseif ($node->name === 'a' && isset($node->has['href']) && ! $has($node, 'href', 'title', 'rel')) { $title = $node->has['title'] ?? ''; $text .= $inner === preg_replace('/([\\\\`*\[\]<$^])/', '\\\\$1', $node->has['href']) && preg_match('@^https?://[^\s<>]+$@', $node->has['href']) ? '<' . $node->has['href'] . '>' : "[$inner](" . (preg_match('/[\s()]/', $node->has['href']) ? '<' . $node->has['href'] . '>' : $node->has['href']) . ($title === '' ? '' : ' "' . str_replace('"', '&quot;', $title) . '"') . ')'; }
            elseif ($node->name === 'img' && isset($node->has['src']) && ! $has($node, 'src', 'alt', 'title', 'loading', 'decoding')) { $text .= '![' . str_replace(['[', ']'], ['\[', '\]'], $node->has['alt'] ?? '') . '](' . $node->has['src'] . (($node->has['title'] ?? '') === '' ? '' : ' "' . str_replace('"', '&quot;', $node->has['title']) . '"') . ')'; }
            elseif ($node->name === 'sup' && count($node->in) === 1 && is_object($node->in[0]) && preg_match('/^#(?:t-)?note-(\d+)$/', $node->in[0]->has['href'] ?? '', $match)) { $text .= "[^$match[1]]"; }
            elseif ($node->name === 'math') { $text .= ($source = Markup::maths_of($node)) === null ? $raw($node) : (($node->has['display'] ?? '') === 'block' ? "\$\$$source\$\$" : "\$$source\$"); }
            elseif ($node->name === 'input') { $text .= isset($node->has['checked']) ? '[x]' : '[ ]'; }
            elseif ($sign && ! $node->has && trim($inner) !== '') { preg_match('/^(\s*)(.*?)(\s*)$/s', $inner, $match); $text .= $match[1] . str_replace('{}', $match[2], $sign) . $match[3]; }
            elseif ($node->name === 'span' && ! $node->has) { $text .= $inner; }
            elseif (in_array($node->name, ['svg', 'video', 'audio', 'picture', 'map', 'iframe'], true)) { $text .= $raw($node); }
            else { $open = Markup::untree([(object) ['name' => $node->name, 'has' => $node->has, 'in' => []]]); $text .= Elements::find($node->name)?->isEmpty ? $open : str_replace("</$node->name>", '', $open) . "$inner</$node->name>"; }
        }
        return $text;
    };
    // Signs that would mean something at the beginning of a line
    $line = static fn ($text) => preg_replace(['/^(\s*)([#>+-]|={3,})(?=\s|$|[=-])/m', '/^(\s*\d+)([.)])(?=\s)/m', '/^:(?=\s|:)/m'], ['$1\\\\$2', '$1\\\\$2', '\\:'], $text);
    $indent = static fn ($text, $by) => preg_replace('/^(?=.)/m', $by, $text);
    $blocks = $run = [];
    $end = static function () use (&$blocks, &$run, $inline, $line) { $text = trim($inline($run)); $run = []; if ($text !== '' && $text !== '\\') { $blocks[] = $line(preg_replace('/^\\\\\n|\\\\$/', '', $text)); } };
    foreach ($nodes as $node) {
        if (! $isBlock($node)) { $run[] = $node; continue; }
        $end();
        $name = $node->name;
        $class = $node->has['class'] ?? '';
        if ($name === 'p' && ! $node->has) { $run = $node->in; $end(); continue; }
        if (preg_match('/^h([1-6])$/', $name, $match) && ! $node->has) { $blocks[] = str_repeat('#', (int) $match[1]) . ' ' . str_replace("\\\n", ' ', trim($inline($node->in))); continue; }
        if ($name === 'hr' && ! $node->has) { $blocks[] = '---'; continue; }
        if ($name === 'blockquote' && ! $node->has) { $blocks[] = preg_replace(['/^/m', '/^> $/m'], ['> ', '>'], Markup::markdown_of($node->in)); continue; }
        if ($name === 'aside' && preg_match('/^box (tip|info|warn|danger)$/', $class, $match)) { $blocks[] = preg_replace(['/^/m', '/^> $/m'], ['> ', '>'], '[!' . ['tip' => 'TIP', 'info' => 'NOTE', 'warn' => 'WARNING', 'danger' => 'CAUTION'][$match[1]] . "]\n" . Markup::markdown_of($node->in)); continue; }
        if ($name === 'pre' && ! $node->has) {
            $code = count($node->in) === 1 && is_object($node->in[0]) && $node->in[0]->name === 'code' ? $node->in[0] : $node;
            if (! array_filter($code->in, 'is_object')) {
                $text = implode('', $code->in);
                $mark = str_contains($text, '```') ? '~~~~' : '```';
                $blocks[] = $mark . preg_replace('/^.*?language-(\S+).*$|^.*$/s', '$1', $code->has['class'] ?? '') . "\n" . rtrim($text, "\n") . "\n$mark";
                continue;
            }
        }
        if (in_array($name, ['ul', 'ol'], true) && ! $has($node, 'start', 'class') && in_array($class, ['', 'checklist'], true) && ! array_filter($node->in, static fn ($item) => is_object($item) && ($item->name !== 'li' || $item->has))) {
            $n = (int) ($node->has['start'] ?? 1);
            $items = [];
            $isLoose = (bool) array_filter($node->in, static fn ($item) => is_object($item) && array_filter($item->in, static fn ($one) => is_object($one) && $one->name === 'p'));
            foreach ($node->in as $item) {
                if (is_string($item)) { continue; }
                $mark = $name === 'ol' ? $n++ . '. ' : '- ';
                $items[] = $mark . ltrim($indent(preg_replace('/^\\\\?\[([ x])\\\\?\]\s*/', '[$1] ', Markup::markdown_of($item->in, ! $isLoose)), str_repeat(' ', strlen($mark))));
            }
            $blocks[] = implode($isLoose ? "\n\n" : "\n", $items);
            continue;
        }
        if ($name === 'dl' && ! $node->has && ! array_filter($node->in, static fn ($item) => is_object($item) && ($item->has || array_filter($item->in, $isBlock)))) {
            $lines = [];
            foreach ($node->in as $item) { if (is_object($item)) { $lines[] = ($item->name === 'dd' ? ': ' : ($lines && str_starts_with(end($lines), ': ') ? "\n" : '')) . str_replace("\\\n", ' ', trim($inline($item->in))); } }
            $blocks[] = implode("\n", $lines);
            continue;
        }
        if ($name === 'table' && ! $node->has && ($table = Markup::rows_of($node)) && count($table) > 1) {
            $rows = [];
            foreach ($table as $n => $row) {
                $cells = array_map(static fn ($cell) => trim(str_replace(["\\\n", '|'], ['<br>', '\|'], str_replace('\\|', '|', $inline($cell->in)))), $row);
                $rows[] = '| ' . implode(' | ', $cells) . ' |';
                if ($n === 0) { $rows[] = '| ' . implode(' | ', array_map(static fn ($cell) => ['left' => ':--', 'right' => '--:', 'center' => ':-:'][preg_replace('/^text-align:\s*(\w+)$/', '$1', $cell->has['style'] ?? '')] ?? '---', $row)) . ' |'; }
            }
            $blocks[] = implode("\n", $rows);
            continue;
        }
        if ($name === 'section' && $class === 'notes') {
            $list = array_values(array_filter($node->in, 'is_object'))[0] ?? null;
            foreach (array_values(array_filter($list->in ?? [], 'is_object')) as $n => $item) { if (is_object($item)) { $item->in = array_filter($item->in, static fn ($one) => ! is_object($one) || ($one->has['class'] ?? '') !== 'note-back'); $blocks[] = '[^' . preg_replace('/\D+/', '', $item->has['id'] ?? (string) ($n + 1)) . ']: ' . ltrim($indent(trim(Markup::markdown_of($item->in)), '    ')); } }
            continue;
        }
        if (in_array($name, ['details', 'aside', 'div', 'section', 'article', 'header', 'footer', 'blockquote', 'fieldset', 'nav', 'address'], true) && array_filter($node->in, $isBlock)) {
            // Between the tags, Markdown goes on after an empty line
            $title = is_object($node->in[0] ?? null) && in_array($node->in[0]->name, ['summary', 'legend'], true) ? array_shift($node->in) : null;
            $open = str_replace("</$name>", '', Markup::untree([(object) ['name' => $name, 'has' => $node->has, 'in' => []]]));
            $blocks[] = $open . ($title ? "\n" . $raw($title) : '') . "\n\n" . Markup::markdown_of($node->in) . "\n\n</$name>";
            continue;
        }
        $blocks[] = $raw($node);
    }
    $end();
    return implode($isTight ? "\n" : "\n\n", $blocks);
};

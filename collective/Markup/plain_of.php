<?php
namespace Collective;

/**
 * Writes parts of HTML as text without any signs that a program would have to understand, but with its paragraphs, lists
 * and tables: for e-mails, calendars, printers, and for listening.
 *
 *     $of = fn ($html) => Markup::plain_of(Markup::tree($html));
 *     $of('<h2>A</h2><p>one <em>two</em><br>three</p><p><img src="/r.png" alt="A rose"></p>')  →  "A\n\none two\nthree\n\n[A rose]"
 *     $of('<ul><li>one</li><li>two<ol start="3"><li>three</li><li><p>four</p></li></ol></li></ul>')  →  "• one\n• two\n  3. three\n  4. four"
 *     $of('<table><tr><th>a</th><th>b</th></tr><tr><td>1</td><td>2</td></tr></table><blockquote><p>x</p><p>y</p></blockquote>')  →  "a | b\n1 | 2\n\n> x\n>\n> y"
 *     $of("<p>See <a href='https://example.com/'>this</a></p><pre>a\n  b</pre>")  →  "See this (https://example.com/)\n\na\n  b"
 */
return function (array $nodes): string {
    $isBlock = static fn ($node) => is_object($node) && ($node->name === 'li' || Elements::find($node->name)?->isBlock);
    $inline = static function (array $nodes) use (&$inline): string {
        $text = '';
        foreach ($nodes as $node) {
            if (is_string($node)) { $text .= preg_replace('/[ \t\r\n]+/', ' ', $node); continue; }
            if ($node->name === 'br') { $text .= "\n"; continue; }
            if ($node->name === 'img') { $text .= ($node->has['alt'] ?? '') === '' ? '' : "[{$node->has['alt']}]"; continue; }
            if ($node->name === 'input') { $text .= isset($node->has['checked']) ? '☑' : '☐'; continue; }
            $inner = $inline($node->in);
            $address = $node->name === 'a' ? (string) ($node->has['href'] ?? '') : '';
            // Tags, names and addresses that already say where they lead need no address behind them
            $text .= preg_match('@^(?:https?|mailto|tel):@i', $address) && ! preg_match('/^[#\@]/', trim($inner)) && ! str_contains($address, preg_replace('/…$/u', '', trim($inner))) ? trim("$inner ($address)") : $inner;
        }
        return $text;
    };
    $tidy = static fn (string $text) => trim(preg_replace('/ *\n */', "\n", preg_replace('/ {2,}/', ' ', $text)));
    $indent = static fn (string $text, string $by) => preg_replace('/^(?=.)/m', $by, $text);
    $blocks = $run = [];
    $end = static function () use (&$blocks, &$run, $inline, $tidy) { $text = $tidy($inline($run)); $run = []; if ($text !== '') { $blocks[] = $text; } };
    foreach ($nodes as $node) {
        if (! $isBlock($node)) { $run[] = $node; continue; }
        $end();
        $text = '';
        if ($node->name === 'hr') { $text = '* * *'; }
        elseif ($node->name === 'pre') { $text = trim(Markup::letters_of($node->in), "\n"); }
        elseif ($node->name === 'blockquote') { $text = preg_replace(['/^/m', '/^> $/m'], ['> ', '>'], Markup::plain_of($node->in)); }
        elseif (in_array($node->name, ['ul', 'ol', 'menu'], true)) {
            $number = (int) ($node->has['start'] ?? 1);
            $lines = [];
            foreach ($node->in as $item) {
                if (! is_object($item)) { continue; }
                $sign = $node->name === 'ol' ? (int) ($item->has['value'] ?? $number) . '. ' : (str_contains($node->has['class'] ?? '', 'checklist') ? '' : '• ');
                $number = (int) ($item->has['value'] ?? $number) + 1;
                $lines[] = $sign . ltrim($indent(preg_replace('/\n\n(?=(?:•|\d+\.) )/', "\n", Markup::plain_of($item->in)), str_repeat(' ', $sign === '' ? 0 : 2)));
            }
            $text = implode("\n", $lines);
        } elseif ($node->name === 'table') {
            $lines = [];
            $walk = static function (array $nodes) use (&$walk, &$lines, $tidy) {
                foreach ($nodes as $one) {
                    if (! is_object($one)) { continue; }
                    if ($one->name === 'tr') { $lines[] = implode(' | ', array_map(static fn ($cell) => str_replace("\n", ' ', $tidy(Markup::plain_of($cell->in))), array_filter($one->in, 'is_object'))); }
                    elseif ($one->name === 'caption') { $lines[] = $tidy(Markup::plain_of($one->in)); }
                    else { $walk($one->in); }
                }
            };
            $walk($node->in);
            $text = implode("\n", $lines);
        } elseif ($node->name === 'dl') {
            $text = implode("\n", array_map(static fn ($one) => is_object($one) ? ($one->name === 'dd' ? $indent(Markup::plain_of($one->in), '  ') : Markup::plain_of($one->in)) : '', array_filter($node->in, 'is_object')));
        } else { $text = Markup::plain_of($node->in); }
        if (trim($text) !== '') { $blocks[] = $text; }
    }
    $end();
    return implode("\n\n", $blocks);
};

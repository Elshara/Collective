<?php
namespace Collective;

/**
 * Makes HTML of Markdown: CommonMark with tables, checklists, footnotes, definition lists, ~~strike~~, ==mark==, ^sup^,
 * ~sub~ and HTML in between. The result still has to be cleaned.
 *
 *     Markup::markdown("# Roses\n\nCut them *back* in **March**.")  →  "<h1>Roses</h1>\n<p>Cut them <em>back</em> in <strong>March</strong>.</p>"
 *     Markup::markdown("- one\n- two\n  - three")  →  "<ul>\n<li>one</li>\n<li>two\n<ul>\n<li>three</li>\n</ul></li>\n</ul>"
 *     Markup::markdown("- [x] done\n- [ ] open")  →  "<ul class=\"checklist\">\n<li><input type=\"checkbox\" checked disabled> done</li>\n<li><input type=\"checkbox\" disabled> open</li>\n</ul>"
 *     Markup::markdown("```php\na < b\n```")  →  '<pre><code class="language-php">a &lt; b</code></pre>'
 */
return function (string $text): string {
    $notes = $links = [];
    $text = str_replace(["\r\n", "\r", "\t"], ["\n", "\n", '    '], $text);
    // [name]: address "title" and [^name]: text are collected first, because they can be used before they are defined
    $text = preg_replace_callback('/^ {0,3}\[\^([^\]\s]+)\]:[ ]*(.*(?:\n(?: {4}.*|(?=\n {4})))*)$/m', static function ($match) use (&$notes) { $notes[$match[1]] = preg_replace('/^ {4}/m', '', $match[2]); return ''; }, $text);
    $text = preg_replace_callback('/^ {0,3}\[([^\]^][^\]]*)\]:\s*<?([^\s>]+)>?(?:\s+["\'(](.*?)["\')])?\s*$/m', static function ($match) use (&$links) { $links[mb_strtolower($match[1])] = [$match[2], $match[3] ?? '']; return ''; }, $text);
    $state = (object) ['links' => $links, 'notes' => $notes, 'used' => []];
    $html = Markup::blocks(explode("\n", $text), $state);
    if ($state->used) {
        $items = '';
        foreach (array_keys($state->used) as $n => $name) { $items .= '<li id="note-' . ($n + 1) . '">' . Markup::blocks(explode("\n", $state->notes[$name]), $state) . ' <a href="#ref-' . ($n + 1) . '" class="note-back" aria-label="' . htmlspecialchars(t('Back to the text')) . '">↩</a></li>'; }
        $html .= "\n<section class=\"notes\">\n<ol>$items</ol>\n</section>";
    }
    return $html;
};

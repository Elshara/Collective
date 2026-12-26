<?php
namespace Collective;

/**
 * Makes HTML of what is within a line of Markdown: bold, links, pictures, code ...
 *
 *     $state = (object) ['links' => ['rose' => ['/roses', '']], 'notes' => ['a' => 'x'], 'used' => []];
 *     $of = fn ($text) => Markup::inline($text, $state);
 *     $of('**bold** __bold__ *it* _it_ ~~no~~ ==mark== H~2~O x^2^')  →  '<strong>bold</strong> <strong>bold</strong> <em>it</em> <em>it</em> <del>no</del> <mark>mark</mark> H<sub>2</sub>O x<sup>2</sup>'
 *     $of('`a < **b**` & snake_case_name \*')  →  '<code>a &lt; **b**</code> &amp; snake_case_name *'
 *     $of('[text](https://a.example/x_y_z "Title") ![A rose](/r.png)')  →  '<a href="https://a.example/x_y_z" title="Title">text</a> <img src="/r.png" alt="A rose">'
 *     $of('[Rose][] <https://a.example> https://b.example/c.')  →  '<a href="/roses">Rose</a> <a href="https://a.example">https://a.example</a> <a href="https://b.example/c">https://b.example/c</a>.'
 *     $of("one  \ntwo <b>three</b>")  →  "one<br>\ntwo <b>three</b>"
 *     $of('||secret|| 5 $ and $6')  →  '<span class="spoiler">secret</span> 5 $ and $6'
 *     str_contains($of('so $x^2$ is'), '<msup><mi>x</mi><mn>2</mn></msup>')  →  true
 *     $of('Note[^a]')  →  'Note<sup><a href="#note-1" id="ref-1">1</a></sup>'
 */
return function (string $text, object $state): string {
    // Finished parts are put aside, so that nothing in them is changed again
    $kept = [];
    $keep = static function (string $html) use (&$kept): string { $kept[] = $html; return "\x02" . (count($kept) - 1) . "\x03"; };
    $text = str_replace(["\x02", "\x03"], '', $text);
    $text = preg_replace_callback('/(?<!`)(`+)(?!`)(.+?)(?<!`)\1(?!`)/s', static fn ($match) => $keep('<code>' . htmlspecialchars(preg_replace('/^ (.*\S.*) $/s', '$1', strtr($match[2], "\n", ' ')), ENT_NOQUOTES) . '</code>'), $text);
    // Blanks to be filled in are no signs for bold or slanted letters
    $text = preg_replace_callback('/\{\{[^{}<>\n]{0,500}\}\}|(?<![\w_\\\\])_{3,}(?![\w_])/u', static fn ($match) => $keep(htmlspecialchars($match[0], ENT_NOQUOTES)), $text);
    $text = preg_replace_callback('/(?<![\\\\$\w])\$(?=[^\s$])((?:\\\\.|[^$\\\\\n]){1,400}?)(?<=[^\s\\\\])\$(?![\d$])/', static fn ($match) => $keep(Markup::maths($match[1])), $text);
    $text = preg_replace_callback('/\\\\([!-\/:-@\[-`{-~])/', static fn ($match) => $keep(htmlspecialchars($match[1], ENT_NOQUOTES)), $text);
    $text = preg_replace_callback('/<(https?:\/\/[^\s<>]+)>/i', static fn ($match) => $keep('<a href="' . htmlspecialchars($match[1]) . '">' . htmlspecialchars($match[1]) . '</a>'), $text);
    $text = preg_replace_callback('/<([\w.+-]+@[\w-]+(?:\.[\w-]+)+)>/', static fn ($match) => $keep('<a href="mailto:' . htmlspecialchars($match[1]) . '">' . htmlspecialchars($match[1]) . '</a>'), $text);
    $text = preg_replace_callback('@</?[a-z][a-z0-9-]*(?:\s+[a-z:_][\w:.-]*(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*\s*/?>|<!--.*?-->@is', static fn ($match) => $keep($match[0]), $text);
    $text = preg_replace_callback('/&(?:#\d{1,7}|#x[0-9a-f]{1,6}|[a-z][a-z0-9]{1,31});/i', static fn ($match) => $keep($match[0]), $text);
    $of = static fn ($address, $title) => '="' . htmlspecialchars($address, ENT_QUOTES, 'UTF-8', false) . '"' . ($title === '' ? '' : ' title="' . htmlspecialchars($title, ENT_QUOTES, 'UTF-8', false) . '"');
    $target = '\(\s*<?((?:[^\s()<>]|\((?:[^\s()<>])*\))*)>?(?:\s+["\'](.*?)["\'])?\s*\)';
    $text = preg_replace_callback('/!\[([^\]]*)\]' . $target . '/', static fn ($match) => $keep('<img src="' . htmlspecialchars($match[2], ENT_QUOTES, 'UTF-8', false) . '" alt="' . htmlspecialchars($match[1], ENT_QUOTES, 'UTF-8', false) . '"' . (($match[3] ?? '') === '' ? '' : ' title="' . htmlspecialchars($match[3]) . '"') . '>'), $text);
    $text = preg_replace_callback('/\[\^([^\]\s]+)\]/', static function ($match) use ($state, $keep) {
        if (! isset($state->notes[$match[1]])) { return $match[0]; }
        $state->used[$match[1]] ??= count($state->used) + 1;
        $n = $state->used[$match[1]];
        return $keep("<sup><a href=\"#note-$n\" id=\"ref-$n\">$n</a></sup>");
    }, $text);
    $brackets = '\[((?:[^\[\]]|\[[^\[\]]*\])*)\]';
    $text = preg_replace_callback("/$brackets$target/", static fn ($match) => $keep('<a href' . $of($match[2], $match[3] ?? '') . '>') . $match[1] . $keep('</a>'), $text);
    $text = preg_replace_callback("/$brackets(?:\s?\[([^\]]*)\])?/", static function ($match) use ($state, $keep, $of) {
        $link = $state->links[mb_strtolower(($match[2] ?? '') !== '' ? $match[2] : $match[1])] ?? null;
        return $link ? $keep('<a href' . $of($link[0], $link[1]) . '>') . $match[1] . $keep('</a>') : $match[0];
    }, $text);
    $text = preg_replace_callback('@(?<![\w/])https?://[^\s<>"\x02\x03]+[^\s<>".,;:!?)\'*_\x02\x03]@i', static fn ($match) => $keep('<a href="' . htmlspecialchars($match[0]) . '">' . htmlspecialchars($match[0]) . '</a>'), $text);
    $text = htmlspecialchars($text, ENT_NOQUOTES);
    $text = preg_replace(['/(?<![*\w])\*\*\*(?=\S)(.+?)(?<=\S)\*\*\*(?![*\w])/s', '/\*\*(?=\S)(.+?[*]?)(?<=\S)\*\*/s', '/(?<![\w_])__(?=\S)(.+?)(?<=\S)__(?![\w_])/s', '/\*(?=\S)(.+?)(?<=\S)\*/s', '/(?<![\w_])_(?=\S)(.+?)(?<=\S)_(?![\w_])/s',
            '/~~(?=\S)(.+?)(?<=\S)~~/s', '/==(?=\S)(.+?)(?<=\S)==/s', '/\+\+(?=\S)(.+?)(?<=\S)\+\+/s', '/(?<!~)~(?=\S)([^~\s]+)~(?!~)/', '/\^(?=\S)([^^\s]+)\^/', '/\|\|(?=\S)(.+?)(?<=\S)\|\|/s', '/ {2,}\n/', '/\\\\\n/'],
        ['<strong><em>$1</em></strong>', '<strong>$1</strong>', '<strong>$1</strong>', '<em>$1</em>', '<em>$1</em>', '<del>$1</del>', '<mark>$1</mark>', '<ins>$1</ins>', '<sub>$1</sub>', '<sup>$1</sup>', '<span class="spoiler">$1</span>', "<br>\n", "<br>\n"], $text);
    for ($i = 0; $i < 5 && str_contains($text, "\x02"); $i++) { $text = preg_replace_callback('/\x02(\d+)\x03/', static fn ($match) => $kept[(int) $match[1]], $text); }
    return $text;
};

<?php
namespace Collective;

/**
 * Makes HTML of BBCode, as it is used in forums. Lines end where they end in the text. The result still has to be cleaned.
 *
 *     Markup::bbcode('[b]Hello[/b] [url=https://a.example]you[/url]')  →  '<p><b>Hello</b> <a href="https://a.example">you</a></p>'
 *     Markup::bbcode("[list][*]one[*]two[/list]")  →  '<ul><li>one</li><li>two</li></ul>'
 *     Markup::bbcode('[quote=Ada]x[/quote]')  →  '<blockquote><p><cite>Ada</cite></p>x</blockquote>'
 *     Markup::bbcode("one\ntwo\n\nthree")  →  '<p>one<br>two</p><p>three</p>'
 *     Markup::bbcode('[code]a < [b][/code]')  →  '<pre><code>a &lt; [b]</code></pre>'
 *     Markup::bbcode('[img]https://a.example/r.png[/img][unknown]')  →  '<p><img src="https://a.example/r.png" alt="">[unknown]</p>'
 */
return function (string $text): string {
    $kept = [];
    $keep = static function (string $html, bool $isBlock = false) use (&$kept): string { $kept[] = $html; return ($isBlock ? "\x01" : '') . "\x02" . (count($kept) - 1) . "\x03" . ($isBlock ? "\x01" : ''); };
    $text = str_replace(["\x01", "\x02", "\x03", "\r\n", "\r"], ['', '', '', "\n", "\n"], trim($text));
    $text = preg_replace_callback('/\[(code|php|html|noparse|plain)(?:=([\w+#-]+))?\]\n?(.*?)\[\/\1\]/is', static fn ($match) => $keep(in_array(strtolower($match[1]), ['noparse', 'plain'], true) ? nl2br(htmlspecialchars($match[3], ENT_NOQUOTES), false) : '<pre><code' . ($match[2] === '' ? '' : " class=\"language-$match[2]\"") . '>' . htmlspecialchars($match[3], ENT_NOQUOTES) . '</code></pre>', ! in_array(strtolower($match[1]), ['noparse', 'plain'], true)), $text);
    $text = htmlspecialchars($text, ENT_QUOTES);
    $value = static fn ($text) => trim($text, " \"'") === '' ? '' : preg_replace('/^(&quot;|&#039;)(.*)\1$/', '$2', trim($text));
    $simple = ['b' => 'b', 'i' => 'i', 'u' => 'u', 's' => 's', 'strike' => 's', 'del' => 'del', 'ins' => 'ins', 'sup' => 'sup', 'sub' => 'sub', 'small' => 'small', 'mark' => 'mark', 'kbd' => 'kbd', 'tt' => 'code', 'em' => 'em', 'strong' => 'strong'];
    $blocks = ['h1' => 'h1', 'h2' => 'h2', 'h3' => 'h3', 'h4' => 'h4', 'h5' => 'h5', 'h6' => 'h6', 'pre' => 'pre', 'p' => 'p', 'table' => 'table', 'tr' => 'tr', 'td' => 'td', 'th' => 'th', 'thead' => 'thead', 'tbody' => 'tbody'];
    $rules = [
        '/\[img(?:=(\d+)x(\d+)| [^\]]*)?\]\s*(\S+?)\s*\[\/img\]/i' => static fn ($m) => $keep('<img src="' . $m[3] . '" alt=""' . ($m[1] === '' ? '' : " width=\"$m[1]\" height=\"$m[2]\"") . '>'),
        '/\[url\]\s*(\S+?)\s*\[\/url\]/i' => static fn ($m) => $keep("<a href=\"$m[1]\">$m[1]</a>"),
        '/\[url=([^\]]+)\](.*?)\[\/url\]/is' => static fn ($m) => $keep('<a href="' . $value($m[1]) . '">') . $m[2] . $keep('</a>'),
        '/\[email\]\s*(\S+?)\s*\[\/email\]/i' => static fn ($m) => $keep("<a href=\"mailto:$m[1]\">$m[1]</a>"),
        '/\[email=([^\]]+)\](.*?)\[\/email\]/is' => static fn ($m) => $keep('<a href="mailto:' . $value($m[1]) . '">') . $m[2] . $keep('</a>'),
        '/\[youtube\]\s*(?:https?:\/\/\S*?(?:v=|be\/))?([\w-]{6,20})\S*?\s*\[\/youtube\]/i' => static fn ($m) => $keep("<iframe src=\"https://www.youtube.com/embed/$m[1]\"></iframe>", true),
        '/\[(?:video|media|embed)(?:=[^\]]*)?\]\s*(https?:\/\/\S+?)\s*\[\/(?:video|media|embed)\]/i' => static fn ($m) => $keep("<iframe src=\"$m[1]\"></iframe>", true),
        '/\[audio\]\s*(\S+?)\s*\[\/audio\]/i' => static fn ($m) => $keep("<audio src=\"$m[1]\" controls></audio>", true),
        '/\[hr\]/i' => static fn ($m) => $keep('<hr>', true),
        '/\[br\]/i' => static fn ($m) => $keep('<br>'),
    ];
    $text = preg_replace_callback_array($rules, $text);
    // Elements around others: repeated, because they can be inside each other
    for ($i = 0; $i < 12; $i++) {
        $before = $text;
        $text = preg_replace_callback('/\[(\w+)(?:=([^\]]*))?\]((?:(?!\[\1[\]=]).)*?)\[\/\1\]/is', static function ($m) use ($simple, $blocks, $value, $keep) {
            [$all, $tag, $of, $inner] = $m;
            $tag = strtolower($tag);
            $of = $value($of);
            $open = static fn ($html, $isBlock = false) => $keep($html, $isBlock);
            if (isset($simple[$tag])) { return $keep("<$simple[$tag]>") . $inner . $keep("</$simple[$tag]>"); }
            if (isset($blocks[$tag])) { return $keep("<$blocks[$tag]>", true) . trim($inner) . $keep("</$blocks[$tag]>", true); }
            switch ($tag) {
                case 'color': case 'colour': return preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $of) ? $keep("<span style=\"color:$of\">") . $inner . $keep('</span>') : $inner;
                case 'bgcolor': case 'highlight': return $keep('<span style="background-color:' . (preg_match('/^(#[0-9a-f]{3,8}|[a-z]+)$/i', $of) ? $of : 'yellow') . '">') . $inner . $keep('</span>');
                case 'size': $size = preg_match('/^\d+$/', $of) ? ((int) $of <= 7 ? [1 => '75%', '85%', '100%', '120%', '150%', '200%', '300%'][(int) $of] ?? '100%' : min(400, max(50, (int) $of)) . '%') : (preg_match('/^(\d+)(px|pt|%|em)$/', $of) ? $of : '100%'); return $keep("<span style=\"font-size:$size\">") . $inner . $keep('</span>');
                case 'font': return $keep('<span style="font-family:' . preg_replace('/[^\w ,-]/', '', $of) . '">') . $inner . $keep('</span>');
                case 'left': case 'right': case 'center': case 'justify': return $keep("<div style=\"text-align:$tag\">", true) . trim($inner) . $keep('</div>', true);
                case 'align': return $keep('<div style="text-align:' . (in_array($of, ['left', 'right', 'center', 'justify'], true) ? $of : 'left') . '">', true) . trim($inner) . $keep('</div>', true);
                case 'indent': return $keep('<div style="margin-left:2em">', true) . trim($inner) . $keep('</div>', true);
                case 'quote': return $keep('<blockquote>' . ($of === '' ? '' : '<p><cite>' . preg_replace('/;.*$/', '', $of) . '</cite></p>'), true) . trim($inner) . $keep('</blockquote>', true);
                case 'spoiler': case 'hide': return $keep('<details><summary>' . ($of === '' ? htmlspecialchars(t('Show more')) : $of) . '</summary>', true) . trim($inner) . $keep('</details>', true);
                case 'list': case 'ul': case 'ol':
                    $kind = $tag === 'ol' || preg_match('/^[1aAiI]$/', $of) ? 'ol' : 'ul';
                    $items = preg_split('/\[\*\]|\[li\]/i', str_ireplace(['[/*]', '[/li]'], '', $inner));
                    array_shift($items);
                    return $keep("<$kind" . (preg_match('/^[aAiI]$/', $of) ? " type=\"$of\"" : '') . '>', true) . implode('', array_map(static fn ($item) => $keep('<li>', true) . trim($item) . $keep('</li>', true), $items)) . $keep("</$kind>", true);
            }
            return "\x04" . $all; // not known: marked, so that it is not looked at again
        }, $text) ?? $text;
        if ($text === $before) { break; }
    }
    // Paragraphs between the blocks; within a block, only line breaks
    $html = '';
    $depth = 0;
    foreach (preg_split('/(\x01+(?:\x02\d+\x03\x01+)+)/', str_replace("\x04", '', $text), -1, PREG_SPLIT_DELIM_CAPTURE) as $part) {
        if ($part !== '' && $part[0] === "\x01") {
            preg_match_all('/\x02(\d+)\x03/', $part, $ids);
            foreach ($ids[1] as $id) { $depth += preg_match('@^<(?!/|hr|iframe|audio)\w+@', $kept[(int) $id]) && ! preg_match('@</pre>$@', $kept[(int) $id]) ? 1 : (str_starts_with($kept[(int) $id], '</') ? -1 : 0); }
            $html .= str_replace("\x01", '', $part);
            continue;
        }
        $part = trim($part, "\n");
        if (trim($part) === '') { continue; }
        if ($depth > 0) { $html .= str_replace("\n", '<br>', $part); continue; }
        foreach (preg_split('/\n{2,}/', $part) as $paragraph) { $html .= '<p>' . str_replace("\n", '<br>', trim($paragraph)) . '</p>'; }
    }
    return preg_replace_callback('/\x02(\d+)\x03/', static fn ($match) => $kept[(int) $match[1]], $html);
};

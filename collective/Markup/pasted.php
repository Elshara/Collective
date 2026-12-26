<?php
namespace Collective;

/**
 * Tidies up HTML that comes from another program or website: lists of Word become lists again, foreign fonts, colours and
 * sizes go away (unless everything is to stay), bold and italic given by a style become elements.
 *
 *     Markup::pasted('<b style="font-weight:normal" id="docs-internal-guid-1"><p style="color:#000"><span style="font-weight:700;font-family:Arial">Hello</span> you</p></b>')  →  '<p><strong>Hello</strong> you</p>'
 *     Markup::pasted('<p class=MsoListParagraph style="mso-list:l0 level1 lfo1"><span style="mso-list:Ignore">·<span> </span></span>one</p><p class=MsoListParagraph style="mso-list:l0 level1 lfo1"><span style="mso-list:Ignore">·</span>two</p>')  →  '<ul><li>one</li><li>two</li></ul>'
 *     Markup::pasted('<div>one</div><div><br></div><div style="text-align:center">two</div>')  →  '<p>one</p><p style="text-align:center">two</p>'
 *     Markup::pasted('<style>p{}</style><p>a</p><script>alert(1)</script>')  →  '<p>a</p>'
 *     Markup::pasted('<p style="color:red">x</p>', true)  →  '<p style="color:red">x</p>'
 */
return function (string $html, bool $isExact = false): string {
    // Only the part that was marked, without the remarks and the parts for Office alone
    if (preg_match('/<!--StartFragment-->(.*)<!--EndFragment-->/s', $html, $match)) { $html = $match[1]; }
    $html = preg_replace(['/<!--\[if[^\]]*\]>.*?<!\[endif\]-->/s', '/<!--.*?-->/s', '/<!\[(if|endif)[^>]*>/', '@</?(o|w|m|v|st1):[^>]*>@i', '@<(style|script|title|xml|template|noscript)\b[^>]*>.*?</\1\s*>@is', '@</?(?:style|script|title|xml|meta|link|template|noscript)\b[^>]*>@i'], '', $html);
    // Lists of Word are paragraphs with a sign in front of them
    $level = 0;
    $close = static function (int $to) use (&$level, &$open): string { $made = ''; while ($level > $to) { $made .= '</li></' . $open[$level] . '>'; $level--; } return $made; };
    $open = [];
    $html = preg_replace_callback('@<p\b([^>]*)>(.*?)</p>\s*|<(?=h\d|table|div|ul|ol)@is', static function ($match) use (&$level, &$open, $close) {
        if (! isset($match[2]) || ! preg_match('/mso-list:\s*l\d+ level(\d+)/i', $match[1], $found)) { return $close(0) . $match[0]; }
        $to = min(6, max(1, (int) $found[1]));
        preg_match('@<span[^>]*mso-list:\s*Ignore[^>]*>(.*?)</span>(?!</span>)@is', $match[2], $sign);
        $kind = preg_match('/^\s*(\w{1,4}[.)])/', html_entity_decode(strip_tags($sign[1] ?? '')), $number) ? 'ol' : 'ul';
        $text = str_replace($sign[0] ?? '', '', $match[2]);
        $text = preg_replace('@^(\s|&nbsp;|</span>)+@', '', $text);
        $made = $close($to);
        if ($level === $to) { $made .= '</li><li>'; }
        while ($level < $to) { $level++; $open[$level] = $kind; $made .= "<$kind><li>"; }
        return $made . $text;
    }, $html) . $close(0);
    $tidy = static function (array $nodes, bool $isInline = false) use (&$tidy, $isExact): array {
        $kept = [];
        foreach ($nodes as $node) {
            if (is_string($node)) { $kept[] = preg_replace('/[ \t\r\n]+/', ' ', $node); continue; }
            $style = [];
            foreach (explode(';', $node->has['style'] ?? '') as $part) { if (str_contains($part, ':')) { [$key, $value] = array_map('trim', explode(':', $part, 2)); $style[strtolower($key)] = $value; } }
            $isBlock = (bool) Elements::find($node->name)?->isBlock;
            // Google Docs puts everything into <b style="font-weight:normal">
            if (($node->name === 'b' || $node->name === 'strong') && preg_match('/^(normal|[1-4]00)$/', $style['font-weight'] ?? '')) { $node->name = 'span'; }
            $marks = [];
            if ($node->name === 'span' || $node->name === 'font') {
                if (preg_match('/^(bold|bolder|[6-9]00)$/', $style['font-weight'] ?? '')) { $marks[] = 'strong'; }
                if (($style['font-style'] ?? '') === 'italic') { $marks[] = 'em'; }
                $line = ($style['text-decoration'] ?? '') . ' ' . ($style['text-decoration-line'] ?? '');
                if (str_contains($line, 'underline')) { $marks[] = 'u'; }
                if (str_contains($line, 'line-through')) { $marks[] = 's'; }
                if (in_array($style['vertical-align'] ?? '', ['super', 'sub'], true)) { $marks[] = $style['vertical-align'] === 'super' ? 'sup' : 'sub'; }
                unset($style['font-weight'], $style['font-style'], $style['text-decoration'], $style['text-decoration-line'], $style['vertical-align']);
            }
            $in = $tidy($node->in, $isInline || ! $isBlock);
            if (! $isExact) {
                $align = $style['text-align'] ?? $node->has['align'] ?? '';
                $style = in_array($align, ['center', 'right', 'justify'], true) && $isBlock ? ['text-align' => $align] : [];
                $node->has = array_intersect_key($node->has, array_flip(['href', 'src', 'alt', 'title', 'width', 'height', 'colspan', 'rowspan', 'start', 'reversed', 'type', 'controls', 'poster', 'srcset', 'datetime', 'cite', 'scope', 'lang', 'dir', 'open', 'checked', 'display', 'encoding', 'srcdoc', 'data', 'span']));
                if ($node->name !== 'img' && $node->name !== 'video' && $node->name !== 'iframe') { unset($node->has['width'], $node->has['height']); }
            } else { unset($node->has['align'], $node->has['class']); $style = array_filter($style, static fn ($key) => ! str_starts_with($key, 'mso-') && ! str_starts_with($key, '-'), ARRAY_FILTER_USE_KEY); }
            unset($node->has['style'], $node->has['id']);
            if ($style) { $node->has['style'] = implode(';', array_map(static fn ($key, $value) => "$key:$value", array_keys($style), $style)); }
            foreach ($marks as $mark) { $in = [(object) ['name' => $mark, 'has' => [], 'in' => $in]]; }
            if (($node->name === 'span' || $node->name === 'font') && ! $node->has) { array_push($kept, ...$in); continue; }
            // Boxes are nothing but paragraphs in most programs
            if (in_array($node->name, ['div', 'section', 'article', 'main', 'header', 'footer'], true) && ! $isExact || $node->name === 'center') {
                $hasBlocks = (bool) array_filter($in, static fn ($one) => is_object($one) && Elements::find($one->name)?->isBlock);
                if ($hasBlocks) { array_push($kept, ...$in); continue; }
                $node->name = 'p';
            }
            $node->in = $in;
            // Empty lines were only there for the distance
            if (! $isExact && in_array($node->name, ['p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'span', 'b', 'strong', 'i', 'em', 'u'], true) && trim(Markup::says($node), " \n\u{a0}") === '' && ! Markup::find($node->in, 'img', 'video', 'audio', 'iframe', 'input', 'svg', 'math')) { if ($isInline || ! $isBlock) { array_push($kept, ...array_filter($in, 'is_string')); } continue; }
            $kept[] = $node;
        }
        return $kept;
    };
    return Markup::clean(trim(Markup::untree($tidy(Markup::tree($html)))));
};

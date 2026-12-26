<?php
namespace Collective;

/**
 * Cleans HTML that somebody has written, so that it cannot do anything but show something: it is read piece by piece, and
 * only the elements and attributes that are described in Elements/ are written anew. All text is escaped and every element
 * is closed, so that a browser cannot find anything else in the result.
 *
 *     Markup::clean('<p onclick="x()">Hello <script>x()</script><b>you')  →  '<p>Hello <b>you</b></p>'
 *     Markup::clean('<a href="java&#10;script:alert(1)">x</a><img src=x onerror=alert(1)>')  →  '<a>x</a><img src="x" alt="" loading="lazy" decoding="async">'
 *     Markup::clean('<svg><style>*{}</style><script>x</script><a href="javascript:x"><circle r="1"/></a></svg><p>y')  →  '<svg><circle r="1"></circle></svg><p>y</p>'
 *     Markup::clean('<math><mtext><img src=x onerror=x><style></math>')  →  '<math><mtext></mtext></math>'
 *     Markup::clean('<ul><li>one<li>two</ul><table><tr><td>1<td>2</table>')  →  '<ul><li>one</li><li>two</li></ul><table><tr><td>1</td><td>2</td></tr></table>'
 *     Markup::clean('a < b & c > d &lt;b&gt; <!-- x -->&nbsp;')  →  'a &lt; b &amp; c &gt; d &lt;b&gt; &nbsp;'
 *     $wrong = static fn ($one) => $one->example && Markup::clean($one->example) !== ($one->gives ?? $one->example);
 *     array_keys(array_filter(Elements::all(), $wrong))  →  []
 */
return function (string|\Stringable|null $html, ?bool $isTrusted = null): string {
    $isTrusted ??= in_array('moderator', Person::current()->rank(), true);
    $html = str_replace("\0", '', \Collective_Text::clean((string) $html));
    $length = strlen($html);
    $output = '';
    $open = []; // elements that are open: [name in the source, name in the result]
    $drawing = null; // the drawing or formula in which we are
    $text = static fn ($text) => str_replace("\u{a0}", '&nbsp;', htmlspecialchars(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'), ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8'));
    $close = static function (int $to) use (&$open, &$drawing, &$output) {
        while (count($open) > $to) { [, $name] = array_pop($open); $output .= "</$name>"; if ($drawing && $drawing->name === $name) { $drawing = null; } }
    };
    $last = static function (array $names, array $borders) use (&$open): ?int {
        for ($i = count($open) - 1; $i >= 0; $i--) { if (in_array($open[$i][1], $names, true)) { return $i; } if (in_array($open[$i][1], $borders, true)) { return null; } }
        return null;
    };
    for ($at = 0; $at < $length;) {
        $start = strpos($html, '<', $at);
        if ($start === false) { $start = $length; }
        if ($start > $at) {
            if (! $drawing || in_array(end($open)[1], $drawing->words, true)) { $output .= $text(substr($html, $at, $start - $at)); }
            $at = $start;
            continue;
        }
        // Comments and declarations
        if (preg_match('/\G<!--(?:-?>|.*?--!?>|.*$)/s', $html, $match, 0, $at) || preg_match('@\G<(?:[!?]|/[^a-z])[^>]*(?:>|$)@i', $html, $match, 0, $at)) { $at += strlen($match[0]); continue; }
        if (! $tag = Markup::tag($html, $at)) { if (! $drawing) { $output .= '&lt;'; } $at++; continue; }
        [$name, $isEnd, $has, $at] = $tag;
        if ($isEnd) { for ($i = count($open) - 1; $i >= 0; $i--) { if ($open[$i][0] === $name) { $close($i); break; } } continue; }
        if ($drawing) {
            $part = array_search($name, array_map('strtolower', $drawing->parts), true);
            if ($part === false) { if ((Elements::find($name)?->keeps ?? '') === 'nothing') { [, $at] = Markup::inside($html, $name, $at); } continue; }
            $isWord = in_array(end($open)[1], $drawing->words, true);
            if ($isWord && ! ($drawing->name === 'svg' && in_array($drawing->parts[$part], $drawing->words, true)) || count($open) > 60) { continue; }
            $name = $drawing->parts[$part];
            $output .= "<$name" . Markup::attributes($drawing, $has, $isTrusted, $name) . '>';
            if (preg_match('@/>$@', substr($html, 0, $at))) { $output .= "</$name>"; } else { $open[] = [strtolower($name), $name]; }
            continue;
        }
        $element = preg_match('/^[a-z][a-z0-9]*$/D', $name) ? Elements::find($name) : null;
        if (! $element || $element->keeps === 'contents') { continue; }
        if ($element->keeps === 'nothing') { [, $at] = Markup::inside($html, $name, $at); continue; }
        if ($element->isSheet) {
            [$inner, $at] = Markup::inside($html, $name, $at);
            if (($rules = Markup::sheet($inner)) !== '') { $output .= "<style>$rules</style>"; }
            continue;
        }
        if ($element->isFrame) {
            $inner = '';
            if (! $element->isEmpty) { [$inner, $at] = Markup::inside($html, $name, $at); }
            $output .= Markup::frame($has, $inner, $isTrusted);
            continue;
        }
        if ($element->within && ! array_intersect($element->within, array_column($open, 1))) { continue; }
        $written = $element->becomes ?? $name;
        if ($element->isBlock && ($i = $last(['p'], ['td', 'th', 'caption', 'table', 'li', 'dd', 'figcaption', 'summary'])) !== null) { $close($i); }
        if ($element->ends && ($i = $last($element->ends[0], $element->ends[1])) !== null) { $close($i); }
        $attributes = Markup::attributes($element, $has, $isTrusted);
        if ($attributes === null) { continue; }
        if ($element->isEmpty) { $output .= "<$written$attributes>" . (in_array($written, ['audio', 'video'], true) ? "</$written>" : ''); continue; }
        if (count($open) >= 60) { continue; }
        $output .= "<$written$attributes>";
        if ($element->isRaw) { [$inner, $at] = Markup::inside($html, $name, $at); $output .= htmlspecialchars($inner, ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8') . "</$written>"; continue; }
        $open[] = [$name, $written];
        if ($element->parts) { $drawing = $element; }
    }
    $close(0);
    return $output;
};

<?php
namespace Collective;

/**
 * Cleans rules for the look (CSS) that belong to one text. With a place, they are written so that they reach nothing
 * outside of it. Selectors with every pseudo-class and pseudo-element, media and container queries, animations, own fonts
 * and own signs for lists are possible; what would load other rules or look at the page around the text is left out.
 *
 *     Markup::sheet('p:hover, .hero > b::before { color: red; position: fixed; content: "→" }')  →  'p:hover,.t-hero > b::before{color:red;content:"→"}'
 *     Markup::sheet('p, body, :root b { color: red }', '#t25-text')  →  '#t25-text p,#t25-text,#t25-text b{color:red}'
 *     Markup::sheet('@import "x.css"; @media (width < 40em) { #top { margin: 0 } }')  →  '@media (width < 40em){#t-top{margin:0}}'
 *     Markup::sheet('@keyframes in { from { opacity: 0 } 50.5% { opacity: .5; } }')  →  '@keyframes in{from{opacity:0}50.5%{opacity:.5}}'
 *     Markup::sheet(':is(body:has(input[value^=a]) *) { background: url(https://x.example/a) } a { background: url(javascript:x) }')  →  ''
 *     Markup::sheet('p { color: red; & b { color: blue } body:has(input) & { top: 0 } </style>')  →  'p{color:red;& b{color:blue}}'
 *     Markup::sheet('@font-face { font-family: Mine; src: url(/files/a.woff2) format("woff2"); evil: 1 } @page { size: A4; margin: 2cm }')  →  '@font-face{font-family:Mine;src:url(/files/a.woff2) format("woff2")}@page{size:A4;margin:2cm}'
 */
return function (string $css, string $place = ''): string {
    $css = str_replace(['</', '<!--', '-->', "\0"], '', preg_replace('@/\*.*?(\*/|$)@s', ' ', substr($css, 0, 300000)));
    // The end of a piece: the first of the signs that is not in quotation marks or brackets
    $end = static function (string $css, int $at, string $signs): int {
        for ($depth = 0, $length = strlen($css); $at < $length; $at++) {
            $sign = $css[$at];
            if ($sign === '"' || $sign === "'") { for ($at++; $at < $length && $css[$at] !== $sign && $css[$at] !== "\n"; $at++) { if ($css[$at] === '\\') { $at++; } } }
            elseif ($sign === '(' || $sign === '[') { $depth++; } elseif ($sign === ')' || $sign === ']') { $depth = max(0, $depth - 1); }
            elseif (! $depth && str_contains($signs, $sign)) { return $at; }
        }
        return min($at, $length);
    };
    $other = [
        'font-face' => 'font-family src font-style font-weight font-display font-stretch font-feature-settings font-variation-settings unicode-range size-adjust ascent-override descent-override line-gap-override',
        'counter-style' => 'system symbols additive-symbols negative prefix suffix range pad fallback speak-as', 'property' => 'syntax inherits initial-value', 'font-palette-values' => 'font-family base-palette override-colors', 'page' => 'size margin margin-top margin-right margin-bottom margin-left page-orientation',
    ];
    $read = static function (string $css, string $kind, string $place, int $depth) use (&$read, $end, $other): string {
        $rules = $styles = '';
        for ($at = 0, $length = strlen($css); $at < $length && $depth < 12;) {
            $to = $end($css, $at, ';{}');
            $piece = trim(substr($css, $at, $to - $at));
            if (($css[$to] ?? ';') !== '{') { $at = $to + 1; if ($kind !== 'sheet' && $piece !== '') { $styles .= "$piece;"; } continue; }
            // The rule goes to the bracket that belongs to it
            for ($close = $to + 1, $open = 1; $open > 0 && $close < $length;) { $close = $end($css, $close, '{}'); $open += ($css[$close] ?? '}') === '{' ? 1 : -1; $close++; }
            $inside = substr($css, $to + 1, max(0, $close - $to - 2 + ($open > 0 ? 1 : 0)));
            $at = $close;
            if ($kind === 'keyframes') {
                if (preg_match('/^(from|to|[\d.]+%)(\s*,\s*(from|to|[\d.]+%))*$/i', $piece) && ($made = $read($inside, 'styles', '', $depth + 1)) !== '') { $rules .= "$piece\{$made}"; }
                continue;
            }
            if (($piece[0] ?? '') === '@') {
                if (! preg_match('/^@(-webkit-)?([a-z-]+)\s*(.*)$/is', $piece, $match) || preg_match('/[<>]{2}|[\\\\;{}]|url\(|expression/i', $match[3]) || strlen($match[3]) > 400) { continue; }
                [$name, $about] = [strtolower($match[2]), trim(preg_replace('/\s+/', ' ', $match[3]))];
                if (in_array($name, ['media', 'supports', 'container', 'layer', 'starting-style'], true)) { if (($made = $read($inside, $kind, $place, $depth + 1)) !== '') { $rules .= "@$name" . ($about === '' ? '' : " $about") . "\{$made}"; } }
                elseif ($name === 'scope') { if (($made = $read($inside, $kind, $place, $depth + 1)) !== '') { $rules .= $made; } }
                elseif ($name === 'keyframes') { if (preg_match('/^[\w-]+$/', $about) && ($made = $read($inside, 'keyframes', '', $depth + 1)) !== '') { $rules .= "@keyframes $about\{$made}"; } }
                elseif (isset($other[$name]) && preg_match('/^[\w\s:-]*$/', $about) && ! ($name === 'property' && preg_match('/^--(accent|on-|main|ground|card|sunken|ink|soft|line|edge|tint|good|bad|warn|round|gap|font|head|shade|float|hue)/', $about))) {
                    $made = Markup::style($inside, explode(' ', $other[$name]));
                    if ($made !== '') { $rules .= "@$name" . ($about === '' ? '' : " $about") . "\{$made}"; }
                }
                continue;
            }
            $selector = Markup::selector($piece, $place, $kind === 'styles');
            if ($selector !== '' && ($made = $read($inside, 'styles', $place === '' ? '' : ' ', $depth + 1)) !== '') { $rules .= "$selector\{$made}"; }
        }
        $styles = $styles === '' ? '' : Markup::style($styles);
        return $styles . ($styles !== '' && $rules !== '' ? ';' : '') . $rules;
    };
    return str_replace('\{', '{', $read($css, 'sheet', $place, 0));
};

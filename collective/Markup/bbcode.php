<?php
namespace Collective;

/**
 * Makes HTML of BBCode, as it is used in forums. Lines end where they end in the text. Every element of HTML can be written
 * as a code as well: [kbd title="Key"]Ctrl[/kbd]. The result still has to be cleaned.
 *
 *     Markup::bbcode('[b]Hello[/b] [url=https://a.example]you[/url]')  →  '<p><strong>Hello</strong> <a href="https://a.example">you</a></p>'
 *     Markup::bbcode("[list]\n[*]one\n[*]two\n[/list]")  →  '<ul><li>one</li><li>two</li></ul>'
 *     Markup::bbcode('[quote=Ada]x[/quote]')  →  '<blockquote><p><cite>Ada</cite></p><p>x</p></blockquote>'
 *     Markup::bbcode("one\ntwo\n\nthree")  →  '<p>one<br>two</p><p>three</p>'
 *     Markup::bbcode('[code]a < [b][/code]')  →  '<pre><code>a &lt; [b]</code></pre>'
 *     Markup::bbcode('[img]https://a.example/r.png[/img][unknown]')  →  '<p><img src="https://a.example/r.png" alt="">[unknown]</p>'
 *     Markup::bbcode('[color=red][size=5]x[/size][/color] [kbd title="T"]Ctrl[/kbd]')  →  '<p><span style="color:red"><span style="font-size:1.5em">x</span></span> <kbd title="T">Ctrl</kbd></p>'
 *     Markup::bbcode('[table][tr][td]a[/td][/tr][/table][center]x[/center]')  →  '<table><tr><td>a</td></tr></table><p style="text-align:center">x</p>'
 */
return function (string $text): string {
    $text = str_replace(["\r\n", "\r", "\u{200b}"], ["\n", "\n", ''], trim($text));
    $escape = static fn ($text) => htmlspecialchars($text, ENT_COMPAT | ENT_SUBSTITUTE, 'UTF-8');
    $simple = ['b' => 'strong', 'i' => 'em', 'u' => 'u', 's' => 's', 'strike' => 's', 'tt' => 'code'];
    $isColour = static fn ($value) => preg_match('/^(#[0-9a-f]{3,8}|[a-z]+|(?:rgb|hsl)a?\([\d\s.,%\/]+\))$/i', $value) === 1;
    $tag = static function (string $name, array $has) use ($escape): string { foreach ($has as $key => $value) { $name .= " $key" . ($value === '' && $key !== 'alt' ? '' : '="' . $escape($value) . '"'); } return $name; };
    // Returns [HTML, whether it is a block]
    $write = static function (object $node) use (&$write, &$inline, &$blocks, $escape, $simple, $isColour, $tag): array {
        [$name, $value, $has] = [$node->name, $node->value, $node->has];
        $source = trim((string) (is_string($node->in[0] ?? null) ? $node->in[0] : ''));
        if (isset($simple[$name])) { return ["<$simple[$name]>" . $inline($node->in) . "</$simple[$name]>", false]; }
        switch ($name) {
            case 'code': case 'php': case 'html': return ['<pre><code' . ($value === '' && $name === 'code' ? '' : ' class="language-' . $escape($value === '' ? $name : $value) . '"') . '>' . htmlspecialchars(preg_replace('/^\n|\n$/D', '', $node->in[0] ?? ''), ENT_NOQUOTES) . '</code></pre>', true];
            case 'style': return ['<style>' . ($node->in[0] ?? '') . '</style>', true];
            case 'c': return ['<code>' . htmlspecialchars($node->in[0] ?? '', ENT_NOQUOTES) . '</code>', false];
            case 'noparse': case 'plain': return [nl2br(htmlspecialchars($node->in[0] ?? '', ENT_NOQUOTES), false), false];
            case 'math': if ($has) { break; } return [Markup::maths($source, $value === 'block'), $value === 'block'];
            case 'url': $href = $value !== '' ? $value : $source; return ['<a href="' . $escape($href) . '">' . ($value !== '' ? $inline($node->in) : $escape($source)) . '</a>', false];
            case 'email': return ['<a href="mailto:' . $escape($value !== '' ? $value : $source) . '">' . $escape($source) . '</a>', false];
            case 'img': if ($source !== '') { $has = ['src' => $source, 'alt' => $has['alt'] ?? ''] + $has + (preg_match('/^(\d+)x(\d+)$/', $value, $match) ? ['width' => $match[1], 'height' => $match[2]] : []); } return ['<' . $tag('img', $has) . '>', false];
            case 'youtube': return ['<iframe src="https://www.youtube.com/embed/' . $escape(preg_match('/(?:v=|be\/|embed\/|^)([\w-]{6,20})/', $source, $match) ? $match[1] : '') . '"></iframe>', true];
            case 'video': case 'media': case 'embed': if ($source !== '') { return ['<iframe src="' . $escape($source) . '"></iframe>', true]; } break;
            case 'audio': if ($source !== '' && ! $has) { return ['<audio src="' . $escape($source) . '"></audio>', true]; } break;
            case 'br': return ['<br>', false];
            case 'color': case 'colour': return $isColour($value) ? ["<span style=\"color:$value\">" . $inline($node->in) . '</span>', false] : [$inline($node->in), false];
            case 'bgcolor': case 'highlight': return ['<span style="background-color:' . ($isColour($value) ? $value : 'yellow') . '">' . $inline($node->in) . '</span>', false];
            case 'size': $size = preg_match('/^[1-7]$/', $value) ? [1 => '.7em', '.85em', '1em', '1.2em', '1.5em', '2em', '3em'][(int) $value] : (preg_match('/^\d+$/', $value) ? min(400, max(50, (int) $value)) . '%' : (preg_match('/^[\d.]+(px|pt|%|r?em)$/', $value) ? $value : '1em')); return ["<span style=\"font-size:$size\">" . $inline($node->in) . '</span>', false];
            case 'font': return ['<span style="font-family:' . preg_replace('/[^\p{L}\d ,-]/u', '', $value) . '">' . $inline($node->in) . '</span>', false];
            case 'left': case 'right': case 'center': case 'justify': case 'align':
                $way = $name === 'align' ? (in_array($value, ['left', 'right', 'center', 'justify'], true) ? $value : 'left') : $name;
                $inner = $blocks($node->in);
                return [preg_match('@^<p>((?:(?!</?p\b).)*)</p>$@s', $inner, $match) ? "<p style=\"text-align:$way\">$match[1]</p>" : "<div style=\"text-align:$way\">$inner</div>", true];
            case 'indent': return ['<div style="margin-inline-start:2em">' . $blocks($node->in) . '</div>', true];
            case 'quote': return ['<blockquote>' . ($value === '' ? '' : '<p><cite>' . $escape(preg_replace('/;.*$/', '', $value)) . '</cite></p>') . $blocks($node->in) . '</blockquote>', true];
            case 'spoiler': case 'hide': return ['<details><summary>' . $escape($value === '' ? t('Show more') : $value) . '</summary>' . $blocks($node->in) . '</details>', true];
            case 'list': case 'ul': case 'ol':
                $kind = $name === 'ol' || preg_match('/^[1aAiI]$/', $value) ? 'ol' : 'ul';
                $items = [];
                foreach ($node->in as $one) { if (is_object($one) && in_array($one->name, ['*', 'li'], true)) { $items[] = [$one, $one->in]; } elseif ($items) { $items[array_key_last($items)][1][] = $one; } }
                if (preg_match('/^[aAiI]$/', $value)) { $has = ['type' => $value] + $has; }
                return ['<' . $tag($kind, $has) . '>' . implode('', array_map(static fn ($item) => '<' . $tag('li', $item[0]->has) . '>' . $blocks($item[1], false) . '</li>', $items)) . "</$kind>", true];
        }
        $element = Elements::find($name);
        if (! $element || $element->keeps || $element->isFrame) { return [$escape($node->source) . ($node->in ? $inline($node->in) . "[/$name]" : ''), false]; }
        if ($element->parts) {
            $draw = static function (object $one) use (&$draw, $escape, $tag) { return '<' . $tag($one->name, $one->has) . '>' . implode('', array_map(static fn ($part) => is_string($part) ? $escape($part) : $draw($part), $one->in)) . "</$one->name>"; };
            return [$draw($node), false];
        }
        if ($element->isEmpty) { return ['<' . $tag($name, $has) . '>', (bool) $element->isBlock]; }
        // Tables, headings and the like keep their contents as they are; other blocks get paragraphs
        $isWords = ! $element->isBlock || preg_match('/^(p|h[1-6]|pre)$/', $name);
        $isParts = in_array($element->group, ['table', 'list'], true) && ! in_array($name, ['td', 'th', 'dd', 'li', 'caption'], true) || $name === 'ruby';
        $inner = $isParts ? implode('', array_map(static fn ($one) => is_string($one) ? trim($escape($one)) : $write($one)[0], $node->in)) : ($isWords ? $inline(trimmed: $element->isBlock ?? false, nodes: $node->in) : $blocks($node->in, ! in_array($name, ['td', 'th', 'dd', 'figure', 'figcaption', 'summary', 'legend', 'picture', 'map', 'video', 'audio', 'search'], true)));
        return ['<' . $tag($name, $has) . ">$inner</$name>", $element->isBlock || $isParts || $element->within];
    };
    $inline = static function (array $nodes, bool $trimmed = false) use (&$write, $escape): string {
        $html = '';
        foreach ($nodes as $node) { $html .= is_string($node) ? str_replace("\n", '<br>', $escape($node)) : $write($node)[0]; }
        return $trimmed ? preg_replace('/^(<br>)+|(<br>)+$/', '', trim($html)) : $html;
    };
    // Paragraphs between the blocks. In a cell or an item, a single line gets none
    $blocks = static function (array $nodes, bool $needsParagraph = true) use (&$write, $escape): string {
        $parts = [];
        $run = '';
        $end = static function () use (&$run, &$parts) { foreach (preg_split('/\n\s*\n/', trim($run)) as $one) { if (trim($one) !== '') { $parts[] = [str_replace("\n", '<br>', trim($one)), false]; } } $run = ''; };
        foreach ($nodes as $node) {
            [$html, $isBlock] = is_string($node) ? [$escape($node), false] : $write($node);
            if ($isBlock) { $end(); $parts[] = [$html, true]; } else { $run .= is_string($node) ? $html : str_replace("\n", ' ', $html); }
        }
        $end();
        $isOne = ! $needsParagraph && count(array_filter($parts, static fn ($part) => ! $part[1])) < 2;
        return implode('', array_map(static fn ($part) => $part[1] || $isOne ? $part[0] : "<p>$part[0]</p>", $parts));
    };
    return $blocks(Markup::codes($text));
};

<?php
namespace Collective;

/**
 * Writes parts of HTML in BBCode. Elements that forums do not know are written in the same way, [kbd]Ctrl[/kbd]: this
 * network understands them.
 *
 *     $of = fn ($html) => Markup::bbcode_of(Markup::tree($html));
 *     $of('<p>one <em>two</em><br>three</p><p>four</p>')  →  "one [i]two[/i]\nthree\n\nfour"
 *     $of('<p><a href="/r">x</a> <img src="/r.png" alt=""> <span style="color:red;font-size:20px">y</span></p>')  →  '[url=/r]x[/url] [img]/r.png[/img] [color=red][size=20px]y[/size][/color]'
 *     $of('<ul><li>one</li><li>two</li></ul><ol type="a"><li>x</li></ol>')  →  "[list]\n[*]one\n[*]two\n[/list]\n\n[list=a]\n[*]x\n[/list]"
 *     $of('<blockquote><p>x</p></blockquote><pre><code class="language-js">a[0]</code></pre>')  →  "[quote]x[/quote]\n\n[code=js]a[0][/code]"
 *     $of('<p style="text-align:center">x</p><kbd title="Key">Ctrl</kbd><details><summary>S</summary><p>x</p></details>')  →  "[center]x[/center]\n\n[kbd title=\"Key\"]Ctrl[/kbd]\n\n[spoiler=S]x[/spoiler]"
 */
return function (array $nodes): string {
    $isBlock = static fn ($node) => is_object($node) && ($node->name === 'li' || $node->name === 'iframe' || Elements::find($node->name)?->isBlock);
    $plain = static fn ($nodes) => implode('', array_map(static fn ($one) => is_string($one) ? $one : Text::plain(Markup::untree([$one])), $nodes));
    $tag = static function (object $node, string $inner): string {
        $has = '';
        foreach ($node->has as $name => $value) { if (! in_array($name, ['loading', 'decoding', 'rel'], true)) { $has .= " $name" . ($value === '' && $name !== 'alt' ? '' : '="' . str_replace(['"', '[', ']'], ['&quot;', '&#91;', '&#93;'], $value) . '"'); } }
        return "[$node->name$has]" . (Elements::find($node->name)?->isEmpty ? '' : "{$inner}[/$node->name]");
    };
    $inline = static function (array $nodes) use (&$inline, $tag, $plain): string {
        $text = '';
        foreach ($nodes as $node) {
            // A bracket that looks like a code is broken with a character nobody sees
            if (is_string($node)) { $text .= preg_replace(['/[ \t\r\n]+/', '/\[(?=\/?[a-z*]+[\]=\s])/i'], [' ', "[\u{200b}"], $node); continue; }
            $code = Elements::find($node->name)?->bbcode;
            if ($node->name === 'br') { $text .= "\n"; continue; }
            if ($node->name === 'a' && isset($node->has['href']) && ! array_diff(array_keys($node->has), ['href', 'rel', 'target'])) { $inner = $inline($node->in); $text .= $inner === $node->has['href'] ? "[url]$inner" . '[/url]' : '[url=' . str_replace([' ', ']', '['], ['%20', '%5D', '%5B'], $node->has['href']) . "]$inner" . '[/url]'; continue; }
            if ($node->name === 'img' && isset($node->has['src']) && ! array_diff(array_keys($node->has), ['src', 'alt', 'width', 'height', 'loading', 'decoding']) && ($node->has['alt'] ?? '') === '') { $text .= '[img' . (isset($node->has['width'], $node->has['height']) ? "={$node->has['width']}x{$node->has['height']}" : '') . ']' . $node->has['src'] . '[/img]'; continue; }
            if ($node->name === 'math' && ($source = Markup::maths_of($node)) !== null) { $text .= ($node->has['display'] ?? '') === 'block' ? "[math=block]$source" . '[/math]' : "[math]$source" . '[/math]'; continue; }
            if ($node->name === 'code' && ! $node->has) { $text .= '[c]' . $plain($node->in) . '[/c]'; continue; }
            $inner = $inline($node->in);
            if ($code && ! $node->has) { $text .= str_replace('{}', $inner, $code); continue; }
            if ($node->name === 'span' && ! array_diff(array_keys($node->has), ['style'])) {
                $around = ['', ''];
                $rest = [];
                foreach (array_filter(explode(';', $node->has['style'] ?? '')) as $rule) {
                    [$property, $value] = array_map('trim', explode(':', $rule, 2)) + ['', ''];
                    $known = ['color' => 'color', 'background-color' => 'bgcolor', 'font-size' => 'size', 'font-family' => 'font'][$property] ?? null;
                    if ($known && ! preg_match('/[\[\]();]/', $value)) { $around = ["$around[0][$known=$value]", "[/$known]{$around[1]}"]; } else { $rest[] = $rule; }
                }
                $text .= $rest ? $tag($node, $inner) : $around[0] . $inner . $around[1];
                continue;
            }
            $text .= $tag($node, $inner);
        }
        return $text;
    };
    $blocks = $run = [];
    $end = static function () use (&$blocks, &$run, $inline) { $text = trim($inline($run)); $run = []; if ($text !== '') { $blocks[] = $text; } };
    foreach ($nodes as $node) {
        if (! $isBlock($node)) { $run[] = $node; continue; }
        $end();
        $name = $node->name;
        $inside = static fn () => trim(Markup::bbcode_of($node->in));
        $keys = array_keys($node->has);
        if ($name === 'p' && ! $keys) { $run = $node->in; $end(); continue; }
        if (($name === 'p' || $name === 'div') && $keys === ['style'] && preg_match('/^text-align:\s*(left|center|right|justify)$/', $node->has['style'], $match)) { $blocks[] = "[$match[1]]" . $inside() . "[/$match[1]]"; continue; }
        if ($name === 'hr' && ! $keys) { $blocks[] = '[hr]'; continue; }
        if ($name === 'blockquote' && ! $keys) { $blocks[] = '[quote]' . $inside() . '[/quote]'; continue; }
        if ($name === 'style') { $blocks[] = '[style]' . $plain($node->in) . '[/style]'; continue; }
        if ($name === 'pre' && ! $keys) { $code = count($node->in) === 1 && is_object($node->in[0]) ? $node->in[0] : $node; preg_match('/language-(\S+)/', $code->has['class'] ?? '', $match); $blocks[] = '[code' . (isset($match[1]) ? "=$match[1]" : '') . ']' . $plain($code->in) . '[/code]'; continue; }
        if (($name === 'ul' || $name === 'ol') && ! array_diff($keys, ['type']) && ! array_filter($node->in, static fn ($item) => is_object($item) && ($item->name !== 'li' || $item->has))) {
            $items = array_map(static fn ($item) => '[*]' . trim(Markup::bbcode_of($item->in)), array_filter($node->in, 'is_object'));
            $blocks[] = '[list' . ($name === 'ol' ? '=' . ($node->has['type'] ?? '1') : '') . "]\n" . implode("\n", $items) . "\n[/list]";
            continue;
        }
        if ($name === 'details' && ! $keys && is_object($node->in[0] ?? null) && $node->in[0]->name === 'summary') { $title = trim($plain(array_shift($node->in)->in)); $blocks[] = "[spoiler=$title]" . $inside() . '[/spoiler]'; continue; }
        if ($name === 'iframe' && ($node->has['class'] ?? '') === 'embed') { $blocks[] = '[embed]' . (Embed::fromUrl($node->has['src'] ?? '')?->page ?? $node->has['src']) . '[/embed]'; continue; }
        $blocks[] = $tag($node, $inside());
    }
    $end();
    return implode("\n\n", $blocks);
};

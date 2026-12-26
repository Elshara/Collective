<?php
namespace Collective;

/**
 * Takes clean HTML apart: texts are strings, elements are objects with name, has (attributes) and in (contents).
 *
 *     $tree = Markup::tree('<p class="lead">A &amp; <b>B</b><br>C</p>');
 *     [$tree[0]->name, $tree[0]->has, $tree[0]->in[0], $tree[0]->in[1]->in, count($tree[0]->in)]  →  ['p', ['class' => 'lead'], 'A & ', ['B'], 4]
 */
return function (string $html): array {
    $all = (object) ['name' => '', 'has' => [], 'in' => []];
    $open = [$all];
    $length = strlen($html);
    for ($at = 0; $at < $length;) {
        $start = strpos($html, '<', $at);
        if ($start === false) { $start = $length; }
        if ($start > $at) { end($open)->in[] = html_entity_decode(substr($html, $at, $start - $at), ENT_QUOTES | ENT_HTML5, 'UTF-8'); $at = $start; continue; }
        if (! $tag = Markup::tag($html, $at)) { end($open)->in[] = '<'; $at++; continue; }
        [$name, $isEnd, $has, $at] = $tag;
        if (! $isEnd) {
            $node = (object) ['name' => $name, 'has' => $has, 'in' => []];
            end($open)->in[] = $node;
            if (! Elements::find($name)?->isEmpty) { $open[] = $node; }
            continue;
        }
        for ($i = count($open) - 1; $i > 0; $i--) { if ($open[$i]->name === $name) { $open = array_slice($open, 0, $i); break; } }
    }
    return $all->in;
};

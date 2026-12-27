<?php
namespace Collective;

/**
 * Shows ways to go as tiles: each is [address, title, icon, what it says, whether it opens as a dialog]. With a title, they stand
 * under a heading of their own.
 *
 *     $html = (string) Talk::tiles([['/photos', 'Photos', 'image', '17'], ['/do/set_look', 'Look', 'palette', '', true]], 'Lists');
 *     [str_contains($html, '<h3'), str_contains($html, 'href="/photos"'), substr_count($html, 'data-does="ask"')]  →  [true, true, 1]
 *     Talk::tiles([])->isEmpty()  →  true
 */
return function (array $ways, string $title = '', mixed $more = null): Html {
    $ways = array_values(array_filter($ways));
    if (! $ways && $more === null) { return Html::raw(''); }
    return Html::section(['data-sieved' => 'group', 'class' => 'tiles'], $title === '' ? null : Html::h3($title, ['class' => 'group-title']), $more,
        $ways ? Html::ul(['class' => 'ways'], array_map(static fn ($way) => Html::li(['data-sieved' => 'one'], Html::a(['href' => $way[0], 'class' => 'way', 'data-does' => empty($way[4]) ? null : 'ask'], $way[2] instanceof Html ? $way[2] : Icon::show($way[2]), Html::span(Html::b($way[1]), ($way[3] ?? '') === '' ? null : [' ', Html::small($way[3])]))), $ways)) : null);
};

<?php
namespace Collective;

/**
 * Finds what somebody could put into a toolbar by its words: whole menus, every function that stands in one, what can be done with whatever will be open, and a line in
 * between. Without words, it begins with the menus. Each has its short name.
 *
 *     Person::current(ada());
 *     $offers = static fn (string $words) => array_column(Toolbar::offers(Menu::at(), $words), 'title', 'key');
 *     [$offers('search')['page:search'], $offers('pin')['deed:pin'], $offers('new')['menu:file/new'], $offers('line')['-'], array_key_first($offers(''))]  →  ['Search', 'Pin', 'New', 'A line in between', 'menu:file']
 *     $offers('zzz')  →  []
 */
return function (Menu $menu, string $words, int $most = 12): array {
    $line = ['key' => '-', 'title' => t('A line in between'), 'icon' => 'minus', 'says' => t('it divides what belongs together'), 'way' => []];
    $all = [...$menu->branches(), ...trim($words) === '' ? [] : $menu->flat(), ...$menu->general(), $line];
    $offers = [];
    foreach (trim($words) === '' ? $all : $menu->find($words, $most * 3, $all) as $one) {
        $key = $menu->key($one);
        if ($key !== '') { $offers[$key] ??= ['key' => $key] + $one; }
        if (count($offers) >= $most) { break; }
    }
    return array_values($offers);
};

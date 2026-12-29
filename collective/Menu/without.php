<?php
namespace Collective;

/**
 * Returns entries without those that stand somewhere else already, by their short names, also out of the lists inside of them.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     array_column($menu->without(['page:search', 'page:home'], ['page:search']), 'title')  →  ['Home']
 *     array_column($menu->without([['title' => 'More', 'holds' => ['page:discover', 'page:search']]], ['page:search'])[0]['holds'], 'title')  →  ['Discover']
 */
return function (Menu $menu, array $entries, array $names): array {
    $names = array_diff($names, ['']);
    $left = array_filter($menu->tidy($entries), static fn ($one) => ! is_array($one) || ! in_array($menu->key($one), $names, true));
    return $menu->tidy(array_map(static fn ($one) => isset($one['holds']) ? ['holds' => $menu->without($one['holds'], $names)] + $one : $one, array_values($left)));
};

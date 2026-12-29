<?php
namespace Collective;

/**
 * What can be built by example, below what it is good for.
 *
 *     Kind::blank(); Person::current(olivia());
 *     $all = Menu::at('/')->holds('build/examples');
 *     [$all[0]['title'], $all[0]['holds'][0]['title'], end($all)['title']]  →  ['To talk', 'Forum', 'All examples on one page']
 */
return function (Menu $menu): array {
    $groups = Example::grouped($menu->person);
    return [
        ...array_map(static fn ($group, $examples) => ['title' => $group, 'icon' => (string) (current($examples)->icon ?: 'lightbulb'), 'holds' => array_map(static fn ($one) => ['isLater' => true] + (array) $menu->entry("menu:build/example/$one"), array_keys($examples))], array_keys($groups), $groups),
        '-', ...$groups ? $menu->pages('build/examples') : [],
    ];
};

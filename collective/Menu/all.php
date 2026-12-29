<?php
namespace Collective;

/**
 * Returns all menus as one list, each with what it holds: for the page with everything, and for the right button beside all ideas.
 *
 *     Person::current(ada());
 *     array_column(Menu::at('/')->all(), 'title')  →  ['File', 'Edit', 'View', 'Actions', 'People', 'Settings', 'Help']
 */
return function (Menu $menu): array {
    $titles = $menu->titles();
    $all = array_map(static fn ($name, $one) => ['title' => $one['title'], 'icon' => (string) Menus::get($name)->icon, 'says' => t((string) Menus::get($name)->about), 'holds' => $menu->holds($name)], array_keys($titles), $titles);
    return array_values(array_filter($all, static fn ($one) => (bool) $one['holds']));
};

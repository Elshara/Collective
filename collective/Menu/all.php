<?php
namespace Collective;

/**
 * Returns all menus as one list, each with what it holds: for the page with everything, for the button on small screens, and for the right button beside all ideas.
 * What somebody has put together comes first. The menus of the program are all there, whatever stands at the top.
 *
 *     Person::current(ada());
 *     $titles = static fn () => array_column(Menu::at('/')->all(), 'title');
 *     $titles()  →  ['File', 'Edit', 'View', 'Actions', 'People', 'Settings', 'Help']
 *     make('toolbar', ['stands' => 'bar', 'entries' => [['what' => 'page:search'], ['what' => 'menu:settings']]], ada());
 *     $titles()  →  ['Search', 'Settings', 'File', 'Edit', 'View', 'Actions', 'People', 'Help']
 */
return function (Menu $menu): array {
    $ways = $menu->ways();
    $has = array_column($ways, 'branch');
    foreach (array_keys($menu->titles()) as $name) { if (! in_array($name, $has, true)) { $ways[] = $menu->entry("menu:$name"); } }
    return $menu->tidy(array_map(static fn ($way) => array_diff_key($way, ['isLater' => 0]), $ways));
};

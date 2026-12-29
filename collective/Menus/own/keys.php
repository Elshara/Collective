<?php
namespace Collective;

/**
 * Every function that has a key, as far as it is possible on the page that is open: those of the program, and those to which somebody has given one. From here the
 * key takes it, wherever its menu or its toolbar stands.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Mine', 'stands' => 'inside', 'entries' => [['what' => 'kind:person', 'keys' => 'Alt+Shift+S'], ['what' => 'deed:pin', 'keys' => 'Alt+Shift+P']]], ada());
 *     $keys = array_column(Menu::at('/')->holds('own/keys'), 'keys', 'title');
 *     [$keys['People'], $keys['Search'], isset($keys['Pin'])]  →  ['Alt+Shift+S', 'S', false]
 */
return function (Menu $menu): array {
    $keys = Toolbar::keys($menu) + array_flip(Menu::keys());
    return array_map(static fn ($what, $key) => $menu->entry($what, ['keys' => (string) $key]), $keys, array_keys($keys));
};

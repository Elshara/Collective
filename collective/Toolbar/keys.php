<?php
namespace Collective;

/**
 * Returns the keys that somebody has given to functions in their toolbars: key => short name. They work on every page, also where the toolbar does not stand.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search', 'keys' => 'Alt+Shift+S'], ['what' => 'page:home']]], ada());
 *     Toolbar::keys(Menu::at('/'))  →  ['Alt+Shift+S' => 'page:search']
 */
return function (Menu $menu): array {
    $keys = [];
    foreach ($menu->toolbars ??= Toolbar::all($menu->person) as $toolbar) {
        foreach ((array) $toolbar->entries as $row) { if (is_array($row) && ! empty($row['keys']) && ! empty($row['what'])) { $keys += [(string) $row['keys'] => (string) $row['what']]; } }
    }
    return $keys;
};

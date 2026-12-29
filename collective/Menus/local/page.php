<?php
namespace Collective;

/**
 * The parts of the page that is open, such as the photos of a person, and what it belongs to. What leads nowhere else than the menu "View" is not said twice.
 *
 *     make('photo', [], ada());
 *     Person::current(ben());
 *     in_array('Ada’s photos', array_column(Menu::at(ada()->url())->holds('local/page'), 'title'), true)  →  true
 *     Menu::at('/photos')->holds('local/page')  →  []
 */
return function (Menu $menu): array {
    $views = Menu::views($menu->made());
    if (count($views) < 2) { return []; }
    $else = array_filter([...$menu->holds('view/places'), ...$menu->holds('view/lists')], 'is_array');
    return $menu->without($views, array_map($menu->key(...), $else));
};

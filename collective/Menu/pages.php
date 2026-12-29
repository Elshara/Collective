<?php
namespace Collective;

/**
 * Returns the pages of the program that belong into one group of a menu: each page says itself, with its fact "menu", where it stands. So a new page appears there by itself.
 *
 *     Person::current(olivia());
 *     in_array('page:manage_people', Menu::at('/')->pages('people/manage'), true)  →  true
 */
return function (Menu $menu, string $name): array {
    $pages = array_filter(Pages::all(), static fn ($page) => $page->menu === $name);
    uasort($pages, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return array_map(static fn ($page) => "page:$page->name", array_values($pages));
};

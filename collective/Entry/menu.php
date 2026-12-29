<?php
namespace Collective;

/**
 * A menu, or a part of one, that opens inside of another: "menu:file/new".
 *
 *     Person::current(ada());
 *     [Entry::menu(Menu::at('/'), 'file/new')['branch'], Entry::menu(Menu::at('/'), 'format')]  →  ['file/new', null]
 */
return function (Menu $menu, string $branch): ?array {
    $door = isset($menu->titles(true)[strtok($branch, '/')]) ? $menu->door($branch) : null;
    return $door ? ['title' => $door[0], 'icon' => $door[1], 'says' => $door[2], 'branch' => $branch, 'address' => $menu->address($branch)] : null;
};

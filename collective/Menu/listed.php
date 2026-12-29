<?php
namespace Collective;

/**
 * Returns what a menu says that it holds, as it stands there: short names, entries and lines. What of it is possible here says holds().
 *
 *     Person::current(ada());
 *     Menu::at('/')->listed('file')  →  ['menu:file/new', 'menu:file/open', 'menu:file/move', 'menu:file/past']
 *     [Menu::at('/')->listed('nothing'), Menu::at('/')->listed('file/nothing'), Menu::at('/')->listed('../file')]  →  [[], [], []]
 */
return function (Menu $menu, string $branch): array {
    [$name, $part, $rest] = explode('/', $branch, 3) + ['', '', ''];
    if (! preg_match('/^[a-z_]+$/D', $name . $part) || ! isset($menu->titles(true)[$name])) { return []; }
    $function = Reader::find("Menus/$name", $part === '' ? 'holds' : $part);
    return $function ? $function($menu, $rest) : ($part === '' ? $menu->groups($name) : []);
};

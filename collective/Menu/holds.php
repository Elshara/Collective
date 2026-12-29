<?php
namespace Collective;

/**
 * Returns what a menu holds, or a menu inside of it: "file" is made by Menus/file/holds.php, "file/new" by Menus/file/new.php, and "format/one/recipe" by
 * Menus/format/one.php, which gets to know that recipes are meant.
 *
 *     Person::current(ada());
 *     $titles = fn (string $branch) => array_column(array_filter(Menu::at('/')->holds($branch), 'is_array'), 'title');
 *     [in_array('New', $titles('file')), in_array('Event', $titles('file/new'))]  →  [true, true]
 *     [$titles('nothing'), $titles('file/../../Setting/get'), $titles('settings/network')]  →  [[], [], []]
 */
return function (Menu $menu, string $branch): array {
    [$name, $part, $rest] = explode('/', $branch, 3) + ['', '', ''];
    if (! preg_match('/^[a-z_]+$/D', $name . $part) || ! isset($menu->titles(true)[$name])) { return []; }
    $function = Reader::find("Menus/$name", $part === '' ? 'holds' : $part);
    return $function ? $menu->tidy($function($menu, $rest)) : [];
};

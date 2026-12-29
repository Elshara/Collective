<?php
namespace Collective;

/**
 * Says whether a menu, or a part of one, holds anything at the moment. It only looks, and does not make every entry.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/photos');
 *     [$menu->isThere('file'), $menu->isThere('file/new'), $menu->isThere('edit/values'), $menu->isThere('format/others')]  →  [true, true, false, false]
 *     Menu::at(make('post', [], ada())->url())->isThere('edit/values')  →  true
 */
return function (Menu $menu, string $branch): bool {
    [$name, $part, $rest] = explode('/', $branch, 3) + ['', '', ''];
    if (! isset($menu->titles($part !== '')[$name])) { return false; }
    if ($part === '') { return true; }
    $function = preg_match('/^[a-z_]+$/D', $part) ? Reader::find("Menus/$name", $part) : null;
    return $function && array_filter($function($menu, $rest), static fn ($entry) => $entry && $entry !== '-');
};

<?php
namespace Collective;

/**
 * Returns how a menu is called, or a part of one: its title, its picture, and what it is good for. A menu says it in its facts, and for each of its parts in the
 * fact "doors". null: there is no such menu.
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/events');
 *     [$menu->door('file')[0], $menu->door('file/new'), $menu->door('format/one/post')[0], $menu->door('file/nothing'), $menu->door('nothing')]  →  ['File', ['New', 'plus', 'a post, a page, a format: whatever can be made here'], 'Posts', null, null]
 */
return function (Menu $menu, string $branch): ?array {
    [$name, $part, $rest] = explode('/', $branch, 3) + ['', '', ''];
    $word = preg_match('/^[a-z_]+$/D', $name) && $name !== 'any' ? Menus::find($name) : null;
    if (! $word) { return null; }
    if ($part === '') { return [t((string) $word->title), (string) $word->icon, t((string) $word->about)]; }
    $door = ((array) $word->doors)[$part] ?? null;
    // Where it depends on what is meant, it is said in the right words already
    if ($door instanceof \Closure) { $door = $door($rest, $menu); return $door ? $door + ['', '', ''] : null; }
    return $door ? [t($door[0]), $door[1] ?? '', t($door[2] ?? '')] : null;
};

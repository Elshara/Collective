<?php
namespace Collective;

/**
 * Returns what a menu is called, or a part of it, for whoever may open it.
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/events');
 *     [$menu->called('file'), $menu->called('file/new'), $menu->called('format/one/post'), $menu->called('settings/page/money'), $menu->called('nothing')]  →  ['File', 'New', 'Posts', 'Money', '']
 *     Person::current(ada());
 *     Menu::at('/events')->called('format/one/post')  →  ''
 */
return function (Menu $menu, string $branch): string {
    $name = (string) strtok($branch, '/');
    if (! isset($menu->titles(true)[$name])) { return ''; }
    return $branch === 'one' ? (string) ($menu->part ?? $menu->idea)?->headline(60) : (string) ($menu->door($branch)[0] ?? '');
};

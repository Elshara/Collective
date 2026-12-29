<?php
namespace Collective;

/**
 * Returns what a menu is called, or a part of it, for whoever may open it.
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/events');
 *     [$menu->called('file'), $menu->called('file/new'), $menu->called('build/format/post'), $menu->called('settings/money'), $menu->called('nothing')]  →  ['File', 'New', 'Posts', 'Money', '']
 *
 * The local menu is called like the thing that it is about.
 *
 *     $menu->called('local')  →  'Local: Events'
 *     Person::current(ada());
 *     Menu::at('/events')->called('build/nothing')  →  ''
 */
return function (Menu $menu, string $branch): string {
    $name = (string) strtok($branch, '/');
    if (! isset($menu->titles(true)[$name])) { return ''; }
    if ($branch !== 'local') { return (string) ($menu->door($branch)[0] ?? ''); }
    $thing = $menu->subject();
    return $thing === '' ? $menu->titles(true)['local'] : t('{menu}: {thing}', ['menu' => $menu->titles(true)['local'], 'thing' => $thing]);
};

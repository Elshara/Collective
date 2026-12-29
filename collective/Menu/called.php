<?php
namespace Collective;

/**
 * Returns what a menu is called, or one inside of it: that is how it is called where it stands.
 *
 *     Person::current(olivia());
 *     $menu = Menu::at('/events');
 *     [$menu->called('file'), $menu->called('file/new'), $menu->called('format/one/post'), $menu->called('settings/page/money'), $menu->called('nothing')]  →  ['File', 'New', 'Posts', 'Money', '']
 */
return function (Menu $menu, string $branch): string {
    $name = (string) strtok($branch, '/');
    if ($branch === $name) { return $name === 'one' ? (string) ($menu->part ?? $menu->idea)?->headline(60) : (string) ($menu->titles(true)[$name]['title'] ?? ''); }
    $find = static function (array $entries) use (&$find, $branch): ?string {
        foreach ($entries as $entry) {
            if (is_array($entry) && ($entry['branch'] ?? '') === $branch) { return $entry['title']; }
            if (is_array($entry) && isset($entry['holds']) && ($title = $find($entry['holds'])) !== null) { return $title; }
        }
        return null;
    };
    return $find($menu->holds($name)) ?? (string) ($menu->titles(true)[$name]['title'] ?? '');
};

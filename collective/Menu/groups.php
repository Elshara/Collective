<?php
namespace Collective;

/**
 * Returns what stands on the first level of a menu: only groups, each named after what people do there. A menu names them in its fact "doors", in their order, and the
 * function of the same name returns what a group holds. So every function has two names before its own: where, what, and then how. Behind them stands what somebody
 * has built and put into this menu: a menu of their own as a group of its own, and everything else below the name of the network.
 *
 *     Person::current(ada());
 *     Menu::at('/')->groups('file')  →  ['menu:file/new', 'menu:file/open', 'menu:file/move', 'menu:file/past']
 *     Setting::set('name', 'Garden');
 *     make('page', ['title' => 'Our rules', 'menu' => 'help'], olivia());
 *     $own = Menu::at('/')->groups('help')[2];
 *     [$own['title'], $own['holds'][0]['title']]  →  ['Garden', 'Our rules']
 */
return function (Menu $menu, string $name): array {
    $doors = array_filter((array) Menus::get($name)->doors, 'is_array');
    $built = $menu->built($name);
    $menus = array_filter($built, static fn ($one) => isset($one['branch']));
    $rest = array_values(array_diff_key($built, $menus));
    return [
        ...array_map(static fn ($part) => "menu:$name/$part", array_keys($doors)), ...array_values($menus),
        ...$rest ? [['title' => (string) Setting::get('name') ?: t('Built here'), 'icon' => 'blocks', 'key' => '', 'holds' => $rest]] : [],
    ];
};

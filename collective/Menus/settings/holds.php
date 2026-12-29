<?php
namespace Collective;

/**
 * One's own settings, and for those who look after the network, everything about it.
 *
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('settings'), 'title')  →  ['You', 'My settings']
 *     Person::current(olivia());
 *     in_array('settings/network', array_column(array_filter(Menu::at('/')->holds('settings'), 'is_array'), 'branch'))  →  true
 */
return function (Menu $menu): array {
    $open = current(array_filter(Network::open($menu->person), static fn ($one) => $one['address'] === '/do/shape_network')); // what has not been decided yet
    return [
        'menu:settings/you', 'menu:settings/mine',
        '-', $menu->entry('menu:settings/network', ['is' => $open ? Text::count($open['count'], 'one question is open', '{n} questions are open') : '']),
        'menu:settings/all', 'menu:settings/mail',
        '-', ...$menu->pages('settings'),
    ];
};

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
        ['title' => t('You'), 'icon' => 'user', 'says' => t('who you are here, and how you like to read'), 'branch' => 'settings/you'],
        ['title' => t('My settings'), 'icon' => 'sliders', 'holds' => $menu->pages('mine')],
        '-', ['title' => t('The network'), 'icon' => 'home', 'is' => $open ? Text::count($open['count'], 'one question is open', '{n} questions are open') : '', 'says' => t('what it is called, who can see it, who can join'), 'branch' => 'settings/network'],
        ['title' => t('All values'), 'icon' => 'list', 'says' => t('one by one, with how each is now'), 'branch' => 'settings/all'],
        ['title' => t('E-mail'), 'icon' => 'mail', 'branch' => 'settings/mail'],
        '-', ...$menu->pages('settings'),
    ];
};

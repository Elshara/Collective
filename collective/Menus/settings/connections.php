<?php
namespace Collective;

/**
 * What leads from here to elsewhere: feeds and other programs, search engines, and the places to which people can pass something on.
 *
 *     Person::current(olivia());
 *     $all = array_column(array_filter(Menu::at('/')->holds('settings/connections'), 'is_array'), 'title');
 *     [$all[0], in_array('New place to share', $all, true)]  →  ['Feeds and connections', true]
 */
return function (Menu $menu): array {
    $values = $menu->person->may('configure') ? array_values(Action::values(Actions::get('configure'), null, ['page' => 'connections'])) : [];
    return [...$menu->pages('settings/connections'), '-', ...$values, '-', ...$menu->things('outlet')];
};

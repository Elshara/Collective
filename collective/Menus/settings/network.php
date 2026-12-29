<?php
namespace Collective;

/**
 * What the network is called, who can see it, who can join, and how it looks: step by step, or one value alone.
 *
 *     Setting::set('name', 'Garden');
 *     Person::current(olivia());
 *     $all = array_column(array_filter(Menu::at('/')->holds('settings/network'), 'is_array'), 'title');
 *     [$all[0], in_array('Who can join the network?', $all, true), count($all) === count(array_unique($all))]  →  ['Step by step', true, true]
 */
return function (Menu $menu): array {
    $of = static fn (string $page): array => $menu->person->may('configure') ? array_values(Action::values(Actions::get('configure'), null, ['page' => $page])) : [];
    return [$menu->entry('do:shape_network', ['title' => t('Step by step'), 'icon' => 'list-ordered']), '-', ...$of('network'), ...$of('safety'), '-', 'do:shape_network?step=theme', 'page:manage_look'];
};

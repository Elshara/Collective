<?php
namespace Collective;

/**
 * What the network is called, who can see it, who can join, and how it looks: each value with how it is now.
 *
 *     Setting::set('name', 'Garden');
 *     Person::current(olivia());
 *     array_values(array_filter(array_column(Menu::at('/')->holds('settings/network'), 'is')))[0]  →  'Garden'
 */
return fn (Menu $menu): array => $menu->person->may('shape_network') ? [...array_values(Action::values(Actions::get('shape_network'))), '-', $menu->entry('do:shape_network', ['title' => t('All of it')]), $menu->entry('page:manage_look')] : [];

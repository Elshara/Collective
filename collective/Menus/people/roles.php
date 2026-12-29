<?php
namespace Collective;

/**
 * Every role that somebody has made for this network, a new one, and all of them on one page.
 *
 *     $role = make('role', ['title' => 'Gardener', 'text' => ''], olivia());
 *     Person::current(olivia());
 *     array_column(array_filter(Menu::at('/')->holds('people/roles'), 'is_array'), 'title')  →  ['New role', 'Gardener', 'All roles']
 */
return fn (Menu $menu): array => $menu->things('role');

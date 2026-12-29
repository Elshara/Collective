<?php
namespace Collective;

/**
 * Returns where a function stands in the menus, as the titles that lead to it: where, what, how.
 *
 *     Person::current(olivia());
 *     [Menu::at('/')->way('do:shape'), Menu::at('/')->way('page:export'), Menu::at('/')->way('page:nonsense')]  →  [['Build', 'Formats', 'New format'], ['File', 'Import and export', 'Export'], []]
 */
return fn (Menu $menu, string $what): array => array_column($menu->path($what), 'title');

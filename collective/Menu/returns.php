<?php
namespace Collective;

/**
 * Writes the way to a function in the menus for the scripts, which open the menus along it: the short name of each entry, one after the other (see Scripts/returns.js).
 *
 *     Person::current(ada());
 *     Menu::returns(Menu::at('/')->path('add:event'))  →  'menu:file menu:file/new add:event'
 *     Menu::returns([['key' => 'at:/details?of=%2Fphotos'], ['key' => '', 'title' => 'To talk']])  →  'at:/details?of=%252Fphotos To%20talk'
 *
 * What only keeps others together has no short name: there, its title stands.
 */
return fn (array $path): string => implode(' ', array_map(static fn ($one) => strtr((string) (($one['key'] ?? '') ?: Menu::says($one)), ['%' => '%25', ' ' => '%20']), $path));

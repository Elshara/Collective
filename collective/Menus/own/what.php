<?php
namespace Collective;

/**
 * The answers of one entry, such as "Light or dark", for a toolbar in which only that entry stands.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/'); $menu->what = 'do:shape_me?step=tone';
 *     in_array('Dark', array_column($menu->holds('own/what'), 'title'), true)  →  true
 */
return fn (Menu $menu): array => $menu->what === '' ? [] : (array) ($menu->entry($menu->what)['holds'] ?? []);

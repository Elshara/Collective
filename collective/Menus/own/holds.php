<?php
namespace Collective;

/**
 * All toolbars of somebody, each as a menu.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Mine', 'stands' => 'menu', 'entries' => [['what' => 'page:search']]], ada());
 *     array_column(Menu::at('/')->holds('own'), 'title')  →  ['Mine']
 */
return fn (Menu $menu): array => array_map(static fn ($one) => ['isLater' => true] + (array) $menu->entry("menu:own/menu/$one->id"), array_values(array_filter($menu->toolbars ??= Toolbar::all($menu->person), static fn ($one) => $menu->isThere("own/menu/$one->id"))));

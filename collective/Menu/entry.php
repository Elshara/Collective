<?php
namespace Collective;

/**
 * Makes an entry from what it does: "add:recipe" begins a recipe, "kind:recipe" shows them all, "idea:12" opens an idea, "page:search" a page of the program,
 * "do:invite_friends" does something, "deed:pin" does something with what is open, "at:/recipes" leads to an address, and "run:print" is a work of the browser.
 * Null means that the person cannot do it, or that there is nothing here to do it with.
 *
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', ['title' => 'Tea'], ada())->url());
 *     array_map(fn ($what) => $menu->entry($what)['address'], ['page:search', 'add:event', 'kind:event'])  →  ['/search', '/do/publish?kind=event', '/events']
 *     [$menu->entry('deed:pin')['title'], $menu->entry('deed:suspend'), $menu->entry('page:manage_roles'), $menu->entry('nothing:like')]  →  ['Pin', null, null, null]
 *
 * What is said besides takes the place of what the entry would say by itself:
 *
 *     $menu->entry('page:search', ['title' => 'Find'])['title']  →  'Find'
 */
return function (Menu $menu, string $what, array $more = []): ?array {
    [$sort, $rest] = explode(':', $what, 2) + ['', ''];
    [$name, $query] = explode('?', $rest, 2) + ['', ''];
    $function = Reader::find('Entry', $sort);
    if (! $function) { return null; }
    parse_str($query, $given);
    $entry = $function($menu, $name, $given);
    return $entry ? $more + ['key' => $what] + $entry + (isset(Menu::keys()[$what]) ? ['keys' => Menu::keys()[$what]] : []) : null;
};

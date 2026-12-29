<?php
namespace Collective;

/**
 * Puts something new on the page that is open, if the person may build on it: "insert:text".
 *
 *     Person::current(olivia());
 *     $page = make('page', ['title' => 'Rules'], olivia());
 *     [Entry::insert(Menu::at($page->url()), 'text')['sends']['page'] === $page->id, Entry::insert(Menu::at('/photos'), 'text'), Entry::insert(Menu::at($page->url()), 'photo')]  →  [true, null, null]
 */
return function (Menu $menu, string $name): ?array {
    $page = $menu->canvas();
    $kind = $page ? Kind::pieces()[$name] ?? null : null;
    if (! $kind || ! $menu->person->may('publish', $name)) { return null; }
    return ['title' => $kind->called('One'), 'icon' => (string) $kind->icon, 'says' => Kind::about($kind), 'address' => '/do/build', 'sends' => ['add' => 1, 'onto' => $name, 'page' => $page->id ?: 'first'], 'asks' => true];
};

<?php
namespace Collective;

/**
 * Leads to a page of the program: "page:search", "page:me?tab=saved". What can be chosen without leaving the page that is open is shown there.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     [Entry::page($menu, 'search')['address'], Entry::page($menu, 'me', ['tab' => 'saved'])['title'], Entry::page($menu, 'manage_people')]  →  ['/search', 'Saved', null]
 *     [Entry::page($menu, 'add')['asks'], isset(Entry::page($menu, 'search')['asks'])]  →  [true, false]
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $page = Pages::find($name);
    $query = http_build_query($given, '', '&', PHP_QUERY_RFC3986);
    $address = Page::at($name) . ($query === '' ? '' : "?$query");
    if (! $page || $page->inner || ! Page::opens($address)) { return null; }
    [$title, $icon] = $page->doors[$query] ?? [(string) $page->title, (string) $page->icon];
    if ($page->pops && $menu->of !== '') { $address .= ($query === '' ? '?' : '&') . 'of=' . rawurlencode($menu->of); }
    // What is waiting there: new notices, new messages
    $counts = $page->counts instanceof \Closure && $menu->person->id ? $page->counts($menu->person) : null;
    $waits = $counts ? ['is' => $counts[0] ? Text::count(...$counts) : '', 'counts' => [$name, $counts[0]]] : [];
    return ['title' => t($title), 'icon' => $icon, 'says' => t((string) $page->about), 'address' => $address] + $waits + ($page->pops ? ['asks' => true] : ['isHere' => $menu->of === $address]);
};

<?php
namespace Collective;

/**
 * Returns the menus of the program that somebody has, the same on every page: name => what it is called. What stands at the top, and which letter opens it, says
 * ways().
 *
 *     Person::current(olivia());
 *     Menu::at('/')->titles()['build']  →  'Build'
 *     Person::current(ada());
 *     array_keys(Menu::at('/')->titles())  →  ['file', 'local', 'view', 'build', 'people', 'settings', 'help']
 *     Person::current(Person::guest());
 *     isset(Menu::at('/')->titles()['file'])  →  false
 *
 * With $isAll come those that are not in the bar as well, such as the menu of one idea.
 */
return function (Menu $menu, bool $isAll = false): array {
    if (isset($menu->titles[(int) $isAll])) { return $menu->titles[(int) $isAll]; }
    $person = $menu->person;
    $words = array_filter(Menus::all(), static fn ($word) => ($isAll || ! $word->isInner) && in_array($person->id ? 'member' : 'visitor', (array) $word->who, true) && (! $word->may || $person->may((string) $word->may)));
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $titles = array_map(static fn ($word) => t((string) $word->title), $words);
    // Visitors see a menu only if it holds something; for everybody else, the menus are the same everywhere
    return $menu->titles[(int) $isAll] = $isAll || $person->id ? $titles : array_filter($titles, static fn ($name) => $words[$name]->can('isThere') ? $words[$name]->isThere($menu) : (bool) $menu->holds($name), ARRAY_FILTER_USE_KEY);
};

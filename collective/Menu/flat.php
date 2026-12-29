<?php
namespace Collective;

/**
 * Returns every entry of every menu in one list, each with the way that leads to it. This is what the search for a function goes through.
 *
 *     Person::current(olivia());
 *     $flat = Menu::at('/')->flat();
 *     current(array_filter($flat, fn ($one) => $one['title'] === 'Event'))['way']  →  ['File', 'New']
 *     count($flat) > 200  →  true
 *
 * What somebody has put together is in there as well, by the words that they have given it. A menu that stands in two places is gone through once.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Garden', 'stands' => 'menu', 'entries' => [['what' => 'page:search', 'title' => 'Look for seeds'], ['what' => 'menu:file']]], ada());
 *     current(array_filter(Menu::at('/')->flat(), fn ($one) => $one['title'] === 'Look for seeds'))['way']  →  ['Garden']
 */
return function (Menu $menu): array {
    $flat = $seen = [];
    $walk = static function (array $entries, array $way) use (&$walk, &$flat, &$seen, $menu): void {
        foreach ($entries as $entry) {
            if (! is_array($entry)) { continue; }
            if (isset($entry['group'])) { $walk($entry['holds'], $way); continue; }
            if (! isset($entry['holds']) && ! isset($entry['branch'])) { if (empty($entry['isOff'])) { $flat[] = $entry + ['way' => $way]; } continue; }
            if (isset($entry['branch'])) { if (isset($seen[$entry['branch']])) { continue; } $seen[$entry['branch']] = true; }
            $walk($entry['holds'] ?? $menu->holds($entry['branch']), [...$way, $entry['title']]);
        }
    };
    // The menus of the program first, so that the way to a function is the one that everybody has
    $walk(array_map(static fn ($name) => $menu->entry("menu:$name"), array_keys($menu->titles())), []);
    $walk($menu->ways(), []);
    $walk($menu->holds('own'), []);
    return $flat;
};

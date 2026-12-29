<?php
namespace Collective;

/**
 * Returns every entry of every menu in one list, each with the way that leads to it. This is what the search for a function goes through.
 *
 *     Person::current(olivia());
 *     $flat = Menu::at('/')->flat();
 *     current(array_filter($flat, fn ($one) => $one['title'] === 'Event'))['way']  →  ['File', 'New']
 *     count($flat) > 200  →  true
 */
return function (Menu $menu): array {
    $flat = [];
    $walk = static function (array $entries, array $way) use (&$walk, &$flat, $menu): void {
        foreach ($entries as $entry) {
            if (! is_array($entry)) { continue; }
            if (isset($entry['group'])) { $walk($entry['holds'], $way); continue; }
            if (! isset($entry['holds']) && ! isset($entry['branch'])) { if (empty($entry['isOff'])) { $flat[] = $entry + ['way' => $way]; } continue; }
            $walk($entry['holds'] ?? $menu->holds($entry['branch']), [...$way, $entry['title']]);
        }
    };
    foreach ($menu->titles() as $name => $title) { $walk($menu->holds($name), [$title['title']]); }
    return $flat;
};

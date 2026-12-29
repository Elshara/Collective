<?php
namespace Collective;

/**
 * Returns where a function stands in the menus, as the titles that lead to it. Only the menus that are needed are looked at.
 *
 *     Person::current(olivia());
 *     [Menu::at('/')->way('do:shape'), Menu::at('/')->way('page:export'), Menu::at('/')->way('page:nonsense')]  →  [['File', 'New', 'To build with', 'Format'], ['File', 'Export'], []]
 */
return function (Menu $menu, string $what): array {
    $later = $seen = [];
    $look = static function (array $entries, array $way) use (&$look, &$later, &$seen, $menu, $what): ?array {
        foreach ($entries as $entry) {
            if (! is_array($entry)) { continue; }
            $here = [...$way, $entry['group'] ?? $entry['title']];
            if (! isset($entry['group']) && $menu->key($entry) === $what) { return $here; }
            if (isset($entry['holds'])) { if ($found = $look($entry['holds'], $here)) { return $found; } }
            elseif (isset($entry['branch']) && ! isset($seen[$entry['branch']])) { $seen[$entry['branch']] = true; $later[] = [$entry['branch'], $here]; }
        }
        return null;
    };
    foreach ($menu->titles() as $name => $title) { if ($found = $look($menu->holds($name), [$title])) { return $found; } }
    // What is fetched later is looked at when everything else has been
    while ($later) { [$branch, $way] = array_shift($later); if ($found = $look($menu->holds($branch), $way)) { return $found; } }
    return [];
};

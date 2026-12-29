<?php
namespace Collective;

/**
 * Returns every entry of every menu in one list, each with the way that leads to it. This is what the search for a function goes through. It can also be only what
 * some entries hold.
 *
 *     Person::current(olivia());
 *     $flat = Menu::at('/')->flat();
 *     current(array_filter($flat, fn ($one) => $one['title'] === 'Event'))['way']  →  ['File', 'New']
 *     count($flat) > 200  →  true
 *     Menu::at('/')->flat(['page:search', ['title' => 'New', 'holds' => ['add:event']]])[1]['way']  →  ['New']
 *
 * What stands on a page has a menu of its own: that is found by the name of the part, and not everything in it.
 *
 *     $page = make('page', ['title' => 'Rules'], olivia()); $text = make('text', ['title' => 'Be kind', 'place' => $page->id], olivia());
 *     Person::current(olivia());
 *     $found = array_filter(Menu::at($page->url())->flat(), fn ($one) => in_array($one['title'], ['Be kind', 'Delete'], true));
 *     array_column($found, 'way')  →  [['Local', 'Edit', 'What stands on it'], ['Local', 'Organise']]
 *
 * What somebody has put together is in there as well, by the words that they have given it. A menu that stands in two places is gone through once.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Garden', 'stands' => 'menu', 'entries' => [['what' => 'page:search', 'title' => 'Look for seeds'], ['what' => 'menu:file']]], ada());
 *     current(array_filter(Menu::at('/')->flat(), fn ($one) => $one['title'] === 'Look for seeds'))['way']  →  ['Garden']
 */
return function (Menu $menu, ?array $entries = null): array {
    $flat = $seen = [];
    $walk = static function (array $entries, array $way) use (&$walk, &$flat, &$seen, $menu): void {
        foreach ($entries as $entry) {
            if (! is_array($entry)) { continue; }
            if (! isset($entry['holds']) && ! isset($entry['branch'])) { if (empty($entry['isOff'])) { $flat[] = $entry + ['way' => $way]; } continue; }
            if (str_starts_with($entry['branch'] ?? '', 'local/part/')) { $flat[] = $entry + ['way' => $way]; continue; }
            if (isset($entry['branch'])) { if (isset($seen[$entry['branch']])) { continue; } $seen[$entry['branch']] = true; }
            $walk($entry['holds'] ?? $menu->holds($entry['branch']), [...$way, $entry['title']]);
        }
    };
    if ($entries !== null) { $walk($menu->tidy($entries), []); return $flat; }
    // The menus of the program first, so that the way to a function is the one that everybody has
    $walk(array_map(static fn ($name) => $menu->entry("menu:$name"), array_keys($menu->titles())), []);
    $walk($menu->ways(), []);
    $walk($menu->holds('own'), []);
    return $flat;
};

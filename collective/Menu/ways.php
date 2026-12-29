<?php
namespace Collective;

/**
 * Returns what stands in the menu at the top, each with the letter that opens it together with Alt: the menus of the program, and those that somebody has put together.
 * Whoever has put together that menu itself has what they have put there, and nothing else. The letter is the first one of a title that nothing before it has.
 *
 *     Person::current(ada());
 *     $ways = static fn () => array_column(Menu::at('/')->ways(), 'title', 'letter');
 *     $ways()  →  ['f' => 'File', 'e' => 'Edit', 'v' => 'View', 'a' => 'Actions', 'p' => 'People', 's' => 'Settings', 'h' => 'Help']
 *     $garden = make('toolbar', ['title' => 'Garden', 'stands' => 'menu', 'entries' => [['what' => 'page:search']]], ada());
 *     array_slice($ways(), -1, 1, true)  →  ['g' => 'Garden']
 *     $bar = make('toolbar', ['stands' => 'bar', 'entries' => [['what' => 'page:search'], ['what' => 'menu:settings']]], ada());
 *     $ways()  →  ['s' => 'Search', 'e' => 'Settings', 'g' => 'Garden']
 */
return function (Menu $menu): array {
    $bar = Toolbar::at($menu, 'bar')[0] ?? null;
    $ways = $bar ? array_values(array_filter(Toolbar::entries($bar, $menu), 'is_array')) : array_map(static fn ($name) => ['isLater' => true] + (array) $menu->entry("menu:$name"), array_keys($menu->titles()));
    foreach (Toolbar::at($menu, 'menu') as $own) {
        $branch = "own/menu/$own->id";
        if (! in_array($branch, array_column($ways, 'branch'), true) && $menu->isThere($branch)) { $ways[] = ['isLater' => true] + (array) $menu->entry("menu:$branch"); }
    }
    $letters = [];
    foreach ($ways as $n => $way) {
        preg_match_all('/\p{L}/u', mb_strtolower($way['title']), $found);
        $ways[$n]['letter'] = $letters[] = (string) current(array_diff($found[0], $letters));
    }
    return $ways;
};

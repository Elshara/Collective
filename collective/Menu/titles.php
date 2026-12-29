<?php
namespace Collective;

/**
 * Returns the menus that somebody has in the bar, the same on every page: name => what it is called, and the letter that opens it together with Alt. That is the
 * first letter of its title that no menu before it has.
 *
 *     Person::current(olivia());
 *     $titles = Menu::at('/')->titles();
 *     [$titles['file']['letter'], $titles['format']['title'], $titles['format']['letter'], count(array_unique(array_column($titles, 'letter'))) === count($titles)]  →  ['f', 'Format', 'o', true]
 *     Person::current(ada());
 *     array_keys(Menu::at('/')->titles())  →  ['file', 'edit', 'view', 'actions', 'people', 'settings', 'help']
 *     Person::current(Person::guest());
 *     isset(Menu::at('/')->titles()['file'])  →  false
 *
 * With $isAll come those that are not in the bar as well, such as the menu of one idea.
 */
return function (Menu $menu, bool $isAll = false): array {
    $person = $menu->person;
    $words = array_filter(Menus::all(), static fn ($word) => ($isAll || ! $word->isInner) && in_array($person->id ? 'member' : 'visitor', (array) $word->who, true) && (! $word->may || $person->may((string) $word->may)));
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $titles = [];
    foreach ($words as $name => $word) {
        $title = t((string) $word->title);
        preg_match_all('/\p{L}/u', mb_strtolower($title), $letters);
        $titles[$name] = ['title' => $title, 'letter' => (string) current(array_diff($letters[0], array_column($titles, 'letter')))];
    }
    // Visitors see a menu only if it holds something; for everybody else, the menus are the same everywhere
    return $isAll || $person->id ? $titles : array_filter($titles, static fn ($name) => $words[$name]->can('isThere') ? $words[$name]->isThere($menu) : (bool) $menu->holds($name), ARRAY_FILTER_USE_KEY);
};

<?php
namespace Collective;

/**
 * Everybody who is here, all spaces, those whom one follows, and what and whom one might like to know.
 *
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('people/find'), 'title')  →  ['All people', 'All spaces', 'People I follow', 'Discover']
 *
 * As long as nothing has been built, visitors find nobody to look for: there is only the way in.
 *
 *     Person::current(Person::guest());
 *     $before = count(Menu::at('/')->holds('people/find')); Kind::blank();
 *     [$before > 0, Menu::at('/')->holds('people/find')]  →  [true, []]
 */
return function (Menu $menu): array {
    if (! $menu->person->id && ! Kind::used()) { return []; }
    $all = static fn (string $kind): ?array => $menu->entry("kind:$kind", ['title' => Kinds::get($kind)->called('All')]);
    return [$all('person'), $all('space'), 'page:me?tab=people', 'page:discover'];
};

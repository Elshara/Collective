<?php
namespace Collective;

/**
 * What can be looked through: the lists that somebody has built, then everything of one kind, and everything on one page.
 *
 *     make('photo', [], ben());
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('view/lists'), 'title')  →  ['Photos', 'How I see things', 'Everything on one page']
 *     make('view', ['title' => 'New photos', 'kinds' => ['photo']], olivia());
 *     array_column(Menu::at('/')->holds('view/lists'), 'title')[0]  →  'New photos'
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $used = array_filter(Kind::used(), static fn ($kind) => ! $kind->places && $kind->group !== 'building' && $person->may('see', $kind->name));
    $counts = $used ? (new Find(['kinds' => array_keys($used)], $person))->groups('kind') : [];
    $kept = array_column((array) $person->shortcuts, 'address');
    $lists = array_filter(array_map(static fn ($name) => $menu->entry("kind:$name"), array_keys(array_intersect_key($used, $counts))), static fn ($one) => $one && ! in_array($one['address'], $kept, true));
    return [...$menu->built('view/lists'), '-', ...array_values($lists), '-', 'page:me?tab=views', $lists || $person->id ? 'page:sitemap' : null];
};

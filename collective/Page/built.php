<?php
namespace Collective;

/**
 * Returns the pages and lists that have been built here and that somebody can open on their own, by their names: id => Idea. A list that stands on a page belongs to
 * that page. Of the lists of others, those count that somebody has made who builds this network.
 *
 *     $page = make('page', ['title' => 'Rules'], olivia());
 *     make('view', ['title' => 'On it', 'place' => $page->id, 'view' => ['kinds' => ['post']]], olivia()); make('view', ['title' => 'All posts', 'view' => ['kinds' => ['post']]], olivia()); make('view', ['title' => 'Mine', 'view' => ['kinds' => ['post']]], ada());
 *     $titles = static fn (Person $person) => array_column(Page::built($person), 'title');
 *     [$titles(ada()), $titles(ben())]  →  [['Rules', 'All posts', 'Mine'], ['Rules', 'All posts']]
 */
return static function (Person $person): array {
    $isMeant = static fn (Idea $list): bool => ! ($list->place && Idea::get($list->place)?->kind === 'page') && ($list->person === $person->id || $list->author()->may('shape'));
    $pages = array_filter(Find::kind('page', ['sort' => 'title'], $person)->ideas(60), static fn ($page) => $page->name !== 'front');
    return $pages + array_filter(Find::kind('view', ['sort' => 'title'], $person)->ideas(40), $isMeant);
};

<?php
namespace Collective;

/**
 * What stands in one toolbar, as a menu that is pulled down.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'menu', 'entries' => [['what' => 'page:search'], ['what' => 'menu:file/new']]], ada());
 *     array_column(Menu::at('/')->holds("own/menu/$toolbar->id"), 'title')  →  ['Search', 'New']
 *     Person::current(ben());
 *     Menu::at('/')->holds("own/menu/$toolbar->id")  →  []
 */
return function (Menu $menu, string $rest): array {
    $toolbar = Idea::get((int) $rest);
    return $toolbar?->kind === 'toolbar' && $menu->person->sees($toolbar) ? Toolbar::entries($toolbar, $menu) : [];
};

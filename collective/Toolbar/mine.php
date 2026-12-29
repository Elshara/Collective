<?php
namespace Collective;

/**
 * Returns the toolbars that a person may change, wherever they stand.
 *
 *     $page = make('page', ['title' => 'Rules'], olivia());
 *     make('toolbar', ['title' => 'On it', 'place' => $page->id, 'entries' => [['what' => 'page:search']]], olivia()); make('toolbar', ['title' => 'Hers', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     [array_column(Toolbar::mine(olivia()), 'title'), array_column(Toolbar::mine(ada()), 'title'), Toolbar::mine(Person::guest())]  →  [['On it'], ['Hers'], []]
 */
return function (Person $person): array {
    return $person->id ? array_values(array_filter(Find::kind('toolbar', ['sort' => 'oldest'], $person)->ideas(80), static fn ($one) => $person->may('edit', $one))) : [];
};

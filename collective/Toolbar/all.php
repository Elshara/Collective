<?php
namespace Collective;

/**
 * Returns the toolbars that stand on every page for a person, the oldest first: their own, and those for everybody. Those of single pages belong to their pages.
 *
 *     $of = static fn (Person $person, string $title) => make('toolbar', ['title' => $title, 'stands' => 'top', 'entries' => [['what' => 'page:search']], 'audience' => 'everyone'], $person);
 *     $of(olivia(), 'For all'); $of(ada(), 'Hers'); $of(ben(), 'His');
 *     $titles = static fn (Person $person) => array_column(Toolbar::all($person), 'title');
 *     [$titles(ada()), $titles(ben()), $titles(Person::guest())]  →  [['For all', 'Hers'], ['For all', 'His'], ['For all']]
 */
return function (Person $person): array {
    return array_values(array_filter(Find::kind('toolbar', ['sort' => 'oldest'], $person)->ideas(80), static fn ($one) => ! $one->place && $one->state === 'public' && ($one->person === $person->id || Toolbar::isForAll($one))));
};

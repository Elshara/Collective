<?php
namespace Collective;

/**
 * What stands on every page can be put away by each person for themselves. What belongs to a page is changed there.
 *
 *     $away = Actions::get('put_away'); $page = make('page', [], olivia());
 *     $of = static fn (array $values, Person $person) => make('toolbar', $values + ['entries' => [['what' => 'page:search']], 'audience' => 'everyone'], $person);
 *     [Action::fits($away, $of(['stands' => 'top'], olivia()), ada()), Action::fits($away, $of(['place' => $page->id], olivia()), ada()), Action::fits($away, $of(['stands' => 'inside'], ada()), ada())]  →  [true, false, false]
 */
return fn (Idea $toolbar, Person $person): bool => ! $toolbar->place && $toolbar->stands !== 'inside' && ($toolbar->person === $person->id || Toolbar::isForAll($toolbar));

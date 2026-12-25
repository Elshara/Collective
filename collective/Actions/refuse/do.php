<?php
namespace Collective;

/**
 * Refuses a request, or ends a membership.
 *
 *     $space = make('space', [], ada()); $space->admit(ben());
 *     Action::run('refuse', ben(), ['place' => $space->id], ada());
 *     $space->roleOf(ben())  →  null
 *     Action::run('refuse', ada(), ['place' => $space->id], ada())->isGood()  →  false
 */
return function (Person $guest, array $values, Person $person): void {
    $space = Space::led((int) $values['place'], $person);
    if ($space->person === $guest->id) { throw new Problem(t('Whoever has made the space stays its host.')); }
    foreach (['member', 'asks', 'follows'] as $relation) { Link::remove($guest->id, $relation, $space->id); }
    $space->recount();
};

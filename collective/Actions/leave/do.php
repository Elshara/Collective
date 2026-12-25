<?php
namespace Collective;

/**
 * Ends a membership.
 *
 *     $space = make('space', [], ada()); $space->admit(ben()); Action::run('leave', $space, [], ben());
 *     [$space->roleOf(ben()), $space->members]  →  [null, 1]
 */
return function (Space $space, array $values, Person $person): void {
    Link::remove($person->id, 'member', $space->id);
    Link::remove($person->id, 'follows', $space->id);
    $space->recount();
};

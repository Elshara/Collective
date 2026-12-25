<?php
namespace Collective;

/**
 * Makes a person a member of a space.
 *
 *     $space = make('space', [], ada()); Link::add(ben()->id, 'asks', $space->id);
 *     $space->admit(ben());
 *     [$space->roleOf(ben()), Link::exists(ben()->id, 'asks', $space->id), Link::exists(ben()->id, 'follows', $space->id)]  →  ['insider', false, true]
 */
return function (Space $space, Person $person, string $role = ''): void {
    Link::add($person->id, 'member', $space->id, $role);
    Link::add($person->id, 'follows', $space->id);
    Link::remove($person->id, 'asks', $space->id);
    Link::remove($space->id, 'invites', $person->id);
    $space->recount();
};

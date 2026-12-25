<?php
namespace Collective;

/**
 * Whoever is not yet a member can join, unless an invitation is needed.
 *
 *     $open = make('space', [], ada()); $closed = make('space', ['joining' => 'invite'], ada());
 *     [Action::fits(Actions::get('join'), $open, ben()), Action::fits(Actions::get('join'), $open, ada()), Action::fits(Actions::get('join'), $closed, ben())]  →  [true, false, false]
 *     Link::add($closed->id, 'invites', ben()->id);
 *     Action::fits(Actions::get('join'), $closed, ben())  →  true
 */
return function (Thing $thing, Person $person): bool {
    return $thing instanceof Space && $thing->roleOf($person) === null && ($thing->joining !== 'invite' || Link::exists($thing->id, 'invites', $person->id));
};

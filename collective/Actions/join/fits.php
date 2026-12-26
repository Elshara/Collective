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
return function (Idea $idea, Person $person): bool {
    return $idea instanceof Space && $idea->roleOf($person) === null && ($idea->joining !== 'invite' || Link::exists($idea->id, 'invites', $person->id));
};

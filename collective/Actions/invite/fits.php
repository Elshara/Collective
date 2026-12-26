<?php
namespace Collective;

/**
 * Members of a space invite others; to a closed space, only its guides do.
 *
 *     $space = make('space', ['joining' => 'invite'], ada()); $space->admit(ben());
 *     [Action::fits(Actions::get('invite'), $space, ada()), Action::fits(Actions::get('invite'), $space, ben()), Action::fits(Actions::get('invite'), $space, cora())]  →  [true, false, true]
 */
return function (Idea $idea, Person $person): bool {
    $roles = $person->roles($idea);
    if (array_intersect(['author', 'guide', 'moderator'], $roles)) { return true; }
    return $idea instanceof Space ? $idea->joining !== 'invite' && in_array('insider', $roles, true) : in_array($idea->audience, ['everyone', 'members'], true);
};

<?php
namespace Collective;

/**
 * Members of a space invite others; to a closed space, only its guides do.
 *
 *     $space = make('space', ['joining' => 'invite'], ada()); $space->admit(ben());
 *     [Action::fits(Actions::get('invite'), $space, ada()), Action::fits(Actions::get('invite'), $space, ben()), Action::fits(Actions::get('invite'), $space, cora())]  →  [true, false, true]
 */
return function (Thing $thing, Person $person): bool {
    $roles = $person->roles($thing);
    if (array_intersect(['author', 'guide', 'moderator'], $roles)) { return true; }
    return $thing instanceof Space ? $thing->joining !== 'invite' && in_array('insider', $roles, true) : in_array($thing->audience, ['everyone', 'members'], true);
};

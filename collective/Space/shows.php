<?php
namespace Collective;

/**
 * Returns whether a person may see what is in a space, and not only that it exists.
 *
 *     $space = make('space', ['contents' => 'insiders'], ada());
 *     [$space->shows(ada()), $space->shows(ben()), $space->shows(cora())]  →  [true, false, true]
 *     $space->contents = 'members';
 *     [$space->shows(ben()), $space->shows(Person::guest())]  →  [true, false]
 */
return function (Space $space, Person $person): bool {
    $limit = $space->limit();
    return $limit === 'everyone' || $limit === 'members' && $person->id || (bool) array_intersect(['insider', 'moderator'], $person->roles($space));
};

<?php
namespace Collective;

/**
 * Whoever has made the space cannot leave it before handing it over.
 *
 *     $space = make('space', [], ada()); $space->admit(ben());
 *     [Action::fits(Actions::get('leave'), $space, ben()), Action::fits(Actions::get('leave'), $space, ada())]  →  [true, false]
 */
return function (Thing $thing, Person $person): bool {
    return $thing->person !== $person->id && Link::exists($person->id, 'member', $thing->id);
};

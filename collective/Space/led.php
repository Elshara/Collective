<?php
namespace Collective;

/**
 * Returns the space with the given number if the person looks after it.
 *
 *     $space = make('space', [], ada());
 *     Space::led($space->id, ada())->id === $space->id  →  true
 *     Space::led($space->id, ben())  →  throws
 */
return function (int $id, Person $person): Space {
    $space = Thing::get($id);
    if (! $space instanceof Space || ! array_intersect(['guide', 'host', 'administrator'], $person->roles($space))) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    return $space;
};

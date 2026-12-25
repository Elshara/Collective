<?php
namespace Collective;

/**
 * Returns the role of a person in a space: host, guide, insider, another one that the space has, or null.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada());
 *     $space->roleOf(ada())  →  'host'
 *     $space->roleOf(ben())  →  null
 *     Link::add(ben()->id, 'member', $space->id, 'guide');
 *     $space->roleOf(ben())  →  'guide'
 */
return function (Space $space, Person $person): ?string {
    if ($person->id && $space->person === $person->id) { return 'host'; }
    $role = $person->id ? Link::value($person->id, 'member', $space->id) : null;
    return $role === '' ? 'insider' : $role;
};

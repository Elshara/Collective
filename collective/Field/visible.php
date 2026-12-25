<?php
namespace Collective;

/**
 * Returns whether a person may see what is in a field of a thing. The author decides this for the fields of the own page.
 *
 *     $ada = ada(); $field = Field::all('person')['birthday'];
 *     [$field->visible($ada, ada()), $field->visible($ada, ben())]  →  [true, false]
 */
return function (Field $field, Thing $thing, ?Person $person = null): bool {
    $who = $thing->who[$field->name] ?? $field->who;
    if (! $who) { return true; }
    $person ??= Person::current();
    return (bool) array_intersect((array) $who, array_merge($person->roles($thing), ['visitor']));
};

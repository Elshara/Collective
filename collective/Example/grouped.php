<?php
namespace Collective;

/**
 * Returns the examples that somebody can follow, below what they are good for: purpose => [name => Word].
 *
 *     Kind::blank();
 *     [array_key_first(Example::grouped(olivia())), array_key_first(current(Example::grouped(olivia())))]  →  ['To talk', 'forum']
 *     Example::grouped(Person::guest())  →  []
 */
return function (?Person $person = null): array {
    $groups = [];
    foreach (Example::all($person) as $name => $example) { $groups[t((string) $example->group)][$name] = $example; }
    return $groups;
};

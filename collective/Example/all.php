<?php
namespace Collective;

/**
 * Returns the examples that somebody can follow, from the first step to the last: name => Word, in groups by what they are good for.
 *
 *     [isset(Example::all(olivia())['forum']), isset(Example::all(ada())['forum']), Example::all(Person::guest())]  →  [true, false, []]
 */
return function (?Person $person = null): array {
    $person ??= Person::current();
    $all = array_filter(Examples::all(), static fn ($example) => Example::find($example->name, $person) !== null);
    uasort($all, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    return $all;
};

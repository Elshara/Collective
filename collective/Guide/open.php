<?php
namespace Collective;

/**
 * Returns the guides that somebody should see: meant for them, not put away, not finished.
 *
 *     array_keys(Guide::open(olivia()))  →  ['start']
 *     Guide::open(ada())  →  []
 *     olivia()->away = ['start'];
 *     Guide::open(olivia())  →  []
 */
return function (Person $person): array {
    return array_filter(Guides::all(), static fn ($guide) => array_intersect((array) $guide->who, $person->rank()) && ! in_array($guide->name, (array) $person->away, true) && array_filter(Guide::steps($guide), static fn ($step) => ! $step['isDone']));
};

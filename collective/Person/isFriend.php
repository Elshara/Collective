<?php
namespace Collective;

/**
 * Returns whether two people follow each other.
 *
 *     Link::add(ada()->id, 'follows', cora()->id);
 *     ada()->isFriend(cora()->id)  →  false
 *     Link::add(cora()->id, 'follows', ada()->id);
 *     ada()->isFriend(cora()->id)  →  true
 */
return function (Person $person, int $other): bool {
    return Link::exists($person->id, 'follows', $other) && Link::exists($other, 'follows', $person->id);
};

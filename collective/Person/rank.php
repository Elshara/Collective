<?php
namespace Collective;

/**
 * Returns the general roles of a person, from the lowest to the highest. Everybody who has signed in is a member.
 *
 *     Person::guest()->rank()  →  ['visitor']
 *     ada()->rank()  →  ['member']
 *     cora()->rank()  →  ['member', 'moderator', 'administrator']
 *     olivia()->rank()  →  ['member', 'moderator', 'administrator', 'owner']
 */
return function (Person $person): array {
    if (! $person->id || $person->origin !== '' || $person->state !== 'public') { return ['visitor']; }
    $ranks = ['member', 'moderator', 'administrator', 'owner'];
    if (strcasecmp($person->name, (string) Setting::get('owner')) === 0) { return $ranks; }
    $place = array_search($person->role, ['member', 'moderator', 'administrator'], true);
    return array_slice($ranks, 0, (int) $place + 1);
};

<?php
namespace Collective;

/**
 * Returns whether somebody is not signed in.
 *
 *     Person::guest()->isGuest()  →  true
 *     ada()->isGuest()  →  false
 */
return function (Person $person): bool {
    return ! $person->id;
};

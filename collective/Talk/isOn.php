<?php
namespace Collective;

/**
 * Returns whether somebody moves around in the conversation, without menus. Guests see the menus, because they cannot build
 * anything yet; members choose it under "Customize".
 *
 *     Talk::isOn(ada())  →  true
 *     ada()->reading = ['home' => 'news'];
 *     [Talk::isOn(ada()), Talk::isOn(Person::guest())]  →  [false, false]
 */
return function (?Person $person = null): bool {
    $person ??= Person::current();
    return $person->id > 0 && Choice::values($person, 'reading')['home'] !== 'news';
};

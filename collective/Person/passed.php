<?php
namespace Collective;

/**
 * Returns the person whose key this is, or null; see Person/pass.php.
 *
 *     $ada = ada(); $key = $ada->pass('feed'); $ada->keep('passes', ['feed' => 1]);
 *     Person::passed($key, 'feed')  →  null
 *     Person::passed($ada->pass('feed'), 'feed')->name  →  'ada'
 */
return function (string $key, string $for): ?Person {
    $person = Thing::get((int) $key);
    return $person instanceof Person && $person->id && $person->state === 'public' && hash_equals($person->pass($for), $key) ? $person : null;
};

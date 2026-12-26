<?php
namespace Collective;

/**
 * Returns a key with which another program may read what this person sees, for example a feed reader or a calendar, which
 * cannot sign in. It works until the person asks for a new one.
 *
 *     $key = ada()->pass('feed');
 *     [Person::passed($key, 'feed')->name, Person::passed($key, 'mail'), Person::passed('1-abc', 'feed')]  →  ['ada', null, null]
 */
return function (Person $person, string $for): string {
    return "$person->id-" . Crypto::sign("$person->id " . (int) ($person->passes[$for] ?? 0), "pass for $for");
};

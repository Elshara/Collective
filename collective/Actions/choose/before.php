<?php
namespace Collective;

/**
 * Returns what has been chosen so far.
 *
 *     Person::current(ada()); ada()->reading = ['tone' => 'dark'];
 *     (Actions::get('choose')->part('before'))([], ['page' => 'reading'])['tone']  →  'dark'
 */
return function (array $things, array $values = []): array {
    return Choice::values(Person::current(), is_string($values['page'] ?? null) ? $values['page'] : 'reading');
};

<?php
namespace Collective;

/**
 * Returns the step that has this short name, for whoever asks, or null if there is none.
 *
 *     Person::current(olivia());
 *     [Example::at('forum.topic')['do'], Example::at('forum.nothing'), Example::at('nothing.topic'), Example::at(''), Example::at('any.topic')]  →  ['shape', null, null, null, null]
 */
return function (string $code, ?Person $person = null): ?array {
    $example = preg_match('/^(\w+)\.(\w+)$/D', $code, $match) && $match[1] !== 'any' ? Examples::find($match[1]) : null;
    return $example ? Example::steps($example, $person)[$match[2]] ?? null : null;
};

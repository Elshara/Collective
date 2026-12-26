<?php
namespace Collective;

/**
 * Puts "a" or "an" before an English name, as it is spoken.
 *
 *     $a = Names::get('a')->part('en');
 *     array_map(static fn ($one) => $a(['one' => $one]), ['photo', 'event', 'hour', 'user', 'unit', 'uncle', 'one-pager', 'FAQ', 'URL'])  →  ['a photo', 'an event', 'an hour', 'a user', 'a unit', 'an uncle', 'a one-pager', 'an FAQ', 'a URL']
 */
return function (array $names): string {
    $one = (string) $names['one'];
    $isVowel = preg_match('/^[A-Z]{2,}/', $one) ? preg_match('/^[AEFHILMNORSX]/', $one) : preg_match('/^(?:[aeio]|u|hour|honest|hono|heir)/i', $one) && ! preg_match('/^(?:eu|ewe|once\b|one\b|uni(?![nmd])|us[aeu]|ut[eio]|ufo|ubi)/i', $one);
    return ($isVowel ? 'an ' : 'a ') . $one;
};

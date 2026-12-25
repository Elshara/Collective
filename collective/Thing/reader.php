<?php
namespace Collective;

/**
 * Returns a function that tells what a field of the thing contains, for conditions and formulas.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $read = Thing::reader($post);
 *     [$read('title'), $read('colour'), $read('kind'), $read('nothing')]  →  ['Roses', 'red', 'post', null]
 *     Condition::all([['title', 'contains', 'rose']], $read)  →  true
 */
return function (Thing $thing): \Closure {
    return static fn (string $name) => $name === 'tags' ? $thing->tags() : $thing->$name;
};

<?php
namespace Collective;

/**
 * Returns a function that tells what a field of the idea contains, for conditions and formulas.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $read = Idea::reader($post);
 *     [$read('title'), $read('colour'), $read('kind'), $read('nothing')]  →  ['Roses', 'red', 'post', null]
 *     Condition::all([['title', 'contains', 'rose']], $read)  →  true
 */
return function (Idea $idea): \Closure {
    return static fn (string $name) => $name === 'tags' ? $idea->tags() : $idea->$name;
};

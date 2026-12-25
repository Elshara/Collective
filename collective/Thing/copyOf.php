<?php
namespace Collective;

/**
 * Returns all values of a thing as an array, so that they can be compared later.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $copy = Thing::copyOf($post);
 *     [$copy['title'], $copy['colour'], isset($copy['revision'])]  →  ['Roses', 'red', false]
 */
return function (Thing $thing): array {
    return array_diff_key($thing->row() + $thing->data, array_flip(['id', 'changed', 'revision', 'replies', 'reactions', 'shares', 'saves', 'views', 'followers', 'members', 'score', 'rating', 'active', 'root', 'circle', 'edited']));
};

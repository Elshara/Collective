<?php
namespace Collective;

/**
 * Returns all values of a thing as an array, so that they can be compared later. What it takes over from what it is in is
 * left out: that follows by itself.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $copy = Thing::copyOf($post);
 *     [$copy['title'], $copy['colour'], isset($copy['revision'])]  →  ['Roses', 'red', false]
 *     $album = make('album', ['audience' => 'friends']);
 *     Thing::copyOf(make('photo', ['place' => $album->id]))['audience']  →  ''
 */
return function (Thing $thing): array {
    $copy = array_diff_key($thing->row() + $thing->data, array_flip(['id', 'changed', 'revision', 'replies', 'reactions', 'shares', 'saves', 'views', 'followers', 'members', 'score', 'rating', 'active', 'root', 'circle', 'around', 'gate', 'edited']));
    if ($thing->gate) { $copy['audience'] = ''; }
    if ($thing->state === 'away') { $copy['state'] = 'public'; }
    return $copy;
};

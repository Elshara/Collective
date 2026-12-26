<?php
namespace Collective;

/**
 * Returns all values of an idea as an array, so that they can be compared later. What it takes over from what it is in is
 * left out: that follows by itself.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $copy = Idea::copyOf($post);
 *     [$copy['title'], $copy['colour'], isset($copy['revision'])]  →  ['Roses', 'red', false]
 *     $album = make('album', ['audience' => 'friends']);
 *     Idea::copyOf(make('photo', ['place' => $album->id]))['audience']  →  ''
 */
return function (Idea $idea): array {
    $copy = array_diff_key($idea->row() + $idea->data, array_flip(['id', 'picture', 'changed', 'revision', 'replies', 'reactions', 'shares', 'saves', 'views', 'followers', 'members', 'score', 'rating', 'active', 'root', 'circle', 'around', 'gate', 'edited']));
    if ($idea->gate) { $copy['audience'] = ''; }
    if ($idea->state === 'away') { $copy['state'] = 'public'; }
    return $copy;
};

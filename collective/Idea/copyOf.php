<?php
namespace Collective;

/**
 * Returns all values of an idea as an array, so that they can be compared later. What follows by itself is left out: counts,
 * what it takes over from what it is in, and what derive.php works out.
 *
 *     $post = make('post', ['title' => 'Roses', 'colour' => 'red']);
 *     $copy = Idea::copyOf($post);
 *     [$copy['title'], $copy['colour'], isset($copy['revision'])]  →  ['Roses', 'red', false]
 *     $album = make('album', ['audience' => 'friends']);
 *     Idea::copyOf(make('photo', ['place' => $album->id]))['audience']  →  ''
 *     isset(Idea::copyOf(make('event', ['time' => ['from' => 1000, 'to' => 2000]]))['ends'])  →  false
 */
return function (Idea $idea): array {
    $copy = array_diff_key($idea->row() + $idea->data, array_flip([...Idea::COUNTS, 'id', 'picture', 'changed', 'revision', 'active', 'root', 'circle', 'around', 'gate', 'edited', 'said', 'latitude', 'longitude']));
    foreach (Field::all($idea->kind) as $name => $field) { if ($field->computed) { unset($copy[$name]); } elseif ($field->type()->is('span')) { unset($copy['ends']); } }
    if ($idea->gate) { $copy['audience'] = ''; }
    if ($idea->state === 'away') { $copy['state'] = 'public'; }
    return $copy;
};

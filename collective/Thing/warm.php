<?php
namespace Collective;

/**
 * Reads at once what a list of things needs: their authors and places, and how the person who looks is connected with
 * them. Without it, every card would ask the database several times.
 *
 *     $posts = [make('post', [], ada()), make('post', [], ben())];
 *     Person::current(cora()); Link::add(cora()->id, 'likes', $posts[1]->id, '❤️');
 *     Thing::warm($posts) === $posts  →  true
 *     Link::value(cora()->id, 'likes', $posts[1]->id)  →  '❤️'
 *     Link::value(cora()->id, 'likes', $posts[0]->id)  →  null
 */
return function (array $things): array {
    if (! $things) { return $things; }
    $ids = $others = [];
    foreach ($things as $thing) { $ids[] = $thing->id; array_push($others, $thing->person, $thing->place, $thing->around, $thing->gate, $thing->circle, $thing->root, (int) $thing->shared); }
    $others = array_values(array_unique(array_filter($others)));
    Thing::many($others);
    Link::warm(Person::current()->id, array_values(array_unique(array_merge($ids, $others))));
    return $things;
};

<?php
namespace Collective;

/**
 * Reads at once what a list of ideas needs: their authors and places, and how the person who looks is connected with
 * them. Without it, every card would ask the database several times.
 *
 *     $posts = [make('post', [], ada()), make('post', [], ben())];
 *     Person::current(cora()); Link::add(cora()->id, 'likes', $posts[1]->id, '❤️');
 *     Idea::warm($posts) === $posts  →  true
 *     Link::value(cora()->id, 'likes', $posts[1]->id)  →  '❤️'
 *     Link::value(cora()->id, 'likes', $posts[0]->id)  →  null
 */
return function (array $ideas): array {
    if (! $ideas) { return $ideas; }
    $ids = $others = [];
    foreach ($ideas as $idea) { $ids[] = $idea->id; array_push($others, $idea->person, $idea->place, $idea->around, $idea->gate, $idea->circle, $idea->root, (int) $idea->shared); }
    $others = array_values(array_unique(array_filter($others)));
    Idea::many($others);
    Link::warm(Person::current()->id, array_values(array_unique(array_merge($ids, $others))));
    Button::counts($ids[0], $ids);
    // How much is in each of them
    $holders = array_filter($ideas, static fn ($idea) => ! $idea instanceof Space && ! $idea instanceof Person);
    if ($holders) { reset($holders)->tally(array_column(array_map(static fn ($idea) => ['id' => $idea->id], $holders), 'id')); }
    return $ideas;
};

<?php
namespace Collective;

/**
 * Returns what a thing is in, what that is in, and so on, the nearest first: number => Thing. An answer belongs to what it
 * answers.
 *
 *     $space = make('space', ['title' => 'Roses']); $post = make('post', ['title' => 'Our trip', 'place' => $space->id]);
 *     $comment = make('comment', ['parent' => $post->id]); $album = make('album', ['title' => 'Photos', 'place' => $comment->id]);
 *     array_keys($album->above()) === [$comment->id, $post->id, $space->id]  →  true
 *     $space->above()  →  []
 */
return function (Thing $thing): array {
    $above = [];
    while (count($above) < 30) {
        $next = Thing::get($thing->parent ? ($thing->root ?: $thing->parent) : $thing->place);
        if (! $next || isset($above[$next->id])) { break; }
        $above[$next->id] = $thing = $next;
    }
    return $above;
};

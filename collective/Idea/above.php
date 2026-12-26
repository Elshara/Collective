<?php
namespace Collective;

/**
 * Returns what an idea is in, what that is in, and so on, the nearest first: number => Idea. An answer belongs to what it
 * answers.
 *
 *     $space = make('space', ['title' => 'Roses']); $post = make('post', ['title' => 'Our trip', 'place' => $space->id]);
 *     $comment = make('comment', ['parent' => $post->id]); $album = make('album', ['title' => 'Photos', 'place' => $comment->id]);
 *     array_keys($album->above()) === [$comment->id, $post->id, $space->id]  →  true
 *     $space->above()  →  []
 */
return function (Idea $idea): array {
    $above = [];
    while (count($above) < 30) {
        $next = Idea::get($idea->parent ? ($idea->root ?: $idea->parent) : $idea->place);
        if (! $next || isset($above[$next->id])) { break; }
        $above[$next->id] = $idea = $next;
    }
    return $above;
};

<?php
namespace Collective;

/**
 * Adapts an idea to where it is: who may see it, in which space it is, and whether it can be seen at all. See inherit.php.
 *
 *     $secret = make('space', ['title' => 'Secret', 'contents' => 'insiders']);
 *     $post = make('post', ['place' => $secret->id, 'audience' => 'everyone']);
 *     [$post->audience, $post->around === $secret->id]  →  ['place', true]
 *     $reply = make('comment', ['parent' => $post->id]);
 *     [$reply->audience, $reply->place === $secret->id, $reply->root === $post->id]  →  ['place', true, true]
 *     make('post', ['place' => $secret->id, 'audience' => 'me'])->audience  →  'me'
 *     $folder = make('folder', ['place' => $post->id]); $inner = make('folder', ['place' => $folder->id]);
 *     [$inner->audience, $inner->gate === $post->id, $inner->around === $secret->id]  →  ['place', true, true]
 *     $folder->place = $inner->id;
 *     $folder->save()  →  throws
 */
return function (Idea $idea): void {
    if ($idea->parent && ($parent = Idea::get($idea->parent))) {
        $above = Idea::get($parent->root ?: $parent->id) ?? $parent;
        $idea->root = $above->id;
        $idea->place = $above->place;
    } else {
        $idea->root = 0;
        $above = $idea->place ? Idea::get($idea->place) : null;
        // What is in nothing else is on the page of its author
        if ($idea->place && ! $above || $above instanceof Person && $above->id === $idea->person) { $idea->place = 0; $above = null; }
        if ($above && $idea->id && ($above->id === $idea->id || isset($above->above()[$idea->id]))) { throw new Problem(t('Something cannot be in itself.'), 'place'); }
    }
    foreach (Idea::inherit($idea->row(), $above?->row()) as $name => $value) { $idea->$name = $value; }
};

<?php
namespace Collective;

/**
 * Adapts a thing to where it is: who may see it, in which space it is, and whether it can be seen at all. See inherit.php.
 *
 *     $secret = make('space', ['title' => 'Secret', 'contents' => 'insiders']);
 *     $post = make('post', ['place' => $secret->id, 'audience' => 'everyone']);
 *     [$post->audience, $post->around === $secret->id]  →  ['place', true]
 *     $reply = make('comment', ['parent' => $post->id]);
 *     [$reply->audience, $reply->place === $secret->id, $reply->root === $post->id]  →  ['place', true, true]
 *     make('post', ['place' => $secret->id, 'audience' => 'me'])->audience  →  'me'
 *     $folder = make('folder', ['place' => $post->id]); $inner = make('folder', ['place' => $folder->id]);
 *     [$inner->audience, $inner->gate === $post->id, $inner->around === $secret->id]  →  ['place', true, true]
 *     $folder->place = $inner->id; $folder->save()  →  throws
 */
return function (Thing $thing): void {
    if ($thing->parent && ($parent = Thing::get($thing->parent))) {
        $above = Thing::get($parent->root ?: $parent->id) ?? $parent;
        $thing->root = $above->id;
        $thing->place = $above->place;
    } else {
        $above = $thing->place ? Thing::get($thing->place) : null;
        // What is in nothing else is on the page of its author
        if ($thing->place && ! $above || $above instanceof Person && $above->id === $thing->person) { $thing->place = 0; $above = null; }
        if ($above && $thing->id && ($above->id === $thing->id || isset($above->above()[$thing->id]))) { throw new Problem(t('Something cannot be in itself.'), 'place'); }
    }
    foreach (Thing::inherit($thing->row(), $above?->row()) as $name => $value) { $thing->$name = $value; }
};

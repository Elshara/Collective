<?php
namespace Collective;

/**
 * Adapts who may see a thing to where it is: an answer is seen by those who see what it answers, and what is in a closed
 * space is seen by its members only.
 *
 *     $secret = make('space', ['title' => 'Secret', 'contents' => 'insiders']);
 *     $post = make('post', ['place' => $secret->id, 'audience' => 'everyone']);
 *     $post->audience  →  'place'
 *     $reply = make('comment', ['parent' => $post->id]);
 *     [$reply->audience, $reply->place === $secret->id, $reply->root === $post->id]  →  ['place', true, true]
 *     make('post', ['place' => $secret->id, 'audience' => 'me'])->audience  →  'me'
 */
return function (Thing $thing): void {
    $parent = $thing->parent ? Thing::get($thing->parent) : null;
    if ($parent) {
        $root = Thing::get($parent->root ?: $parent->id) ?? $parent;
        $thing->root = $root->id;
        $thing->place = $root->place;
        $thing->circle = $root->circle ?: $root->person;
        // A person's page can be seen by everyone who may see the person
        if ($thing->audience !== 'me' || $thing->person !== $root->person) { $thing->audience = $root->audience; }
        return;
    }
    $thing->circle = $thing->person;
    $place = $thing->place ? Thing::get($thing->place) : null;
    if ($place && $place->contents === 'insiders' && in_array($thing->audience, ['everyone', 'members', 'followers', 'friends'], true)) { $thing->audience = 'place'; }
    if ($place && $place->contents === 'members' && $thing->audience === 'everyone') { $thing->audience = 'members'; }
    if (! $place && $thing->audience === 'place') { $thing->audience = 'members'; }
};

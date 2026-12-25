<?php
namespace Collective;

/**
 * Returns whether the author of a thing allows a person to do something with it. People choose for each sort of
 * interaction who may do it, for everything they post and for single things: everyone, followers, friends or nobody.
 *
 *     $post = make('post', ['allows' => ['reply' => 'friends']], ada());
 *     [ben()->allowed('reply', $post), ben()->allowed('like', $post), ada()->allowed('reply', $post)]  →  [false, true, true]
 *     Link::add(ada()->id, 'follows', ben()->id); Link::add(ben()->id, 'follows', ada()->id);
 *     ben()->allowed('reply', $post)  →  true
 *     $ada = ada(); $ada->allows = ['like' => 'nobody'];
 *     ben()->allowed('like', $post)  →  false
 */
return function (Person $person, string $action, Thing $thing, ?array $roles = null): bool {
    $choice = $thing->allows[$action] ?? null;
    if ($choice === null) {
        $of = $thing->kind === 'person' ? $thing : ($thing->root ? Thing::get($thing->root) : $thing);
        $choice = $of?->allows[$action] ?? ($of && $of->person ? Thing::get($of->person)?->allows[$action] ?? null : null);
    }
    if ($choice === null || $choice === 'everyone') { return true; }
    $roles ??= $person->roles($thing);
    if (array_intersect(['author', 'coauthor', 'moderator', 'guide', 'host'], $roles)) { return true; }
    return match ($choice) {
        'followers' => (bool) array_intersect(['follower', 'friend', 'circle_follower', 'circle_friend'], $roles),
        'friends' => (bool) array_intersect(['friend', 'circle_friend'], $roles),
        'place' => in_array('insider', $roles, true),
        default => false,
    };
};

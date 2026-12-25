<?php
namespace Collective;

/**
 * Returns whether a person may see a thing. Find::visible() asks the database the same question for lists.
 *
 *     $post = make('post', ['audience' => 'friends'], ada());
 *     [ada()->sees($post), ben()->sees($post), Person::guest()->sees($post)]  →  [true, false, false]
 *     Link::add(ada()->id, 'follows', ben()->id); Link::add(ben()->id, 'follows', ada()->id);
 *     ben()->sees($post)  →  true
 *     $draft = make('post', ['state' => 'draft'], ada());
 *     [ada()->sees($draft), olivia()->sees($draft)]  →  [true, false]
 *     $waiting = make('post', ['state' => 'waiting'], ada());
 *     [ben()->sees($waiting), cora()->sees($waiting)]  →  [false, true]
 */
return function (Person $person, Thing $thing): bool {
    if ($person->id && $thing->person === $person->id && $thing->state !== 'deleted') { return true; }
    $roles = $person->roles($thing);
    $isKeeper = (bool) array_intersect(['moderator', 'guide', 'host'], $roles);
    if (in_array($thing->audience, ['me', 'people'], true) && ! in_array('invited', $roles, true)) { return false; }
    if ($thing->state === 'public' ? $thing->published > time() : ! in_array($thing->state, ['waiting', 'hidden', 'deleted', 'scheduled'], true)) { return false; }
    if ($thing->state !== 'public' && ! $isKeeper) { return false; }
    if (! $isKeeper && Rule::says('never', array_diff($roles, array_slice($person->rank(), 0, -1)), 'see', $thing->kind)) { return false; }
    if ($person->id && (Link::exists($thing->person, 'blocks', $person->id) || Link::exists($person->id, 'blocks', $thing->person)) && ! $isKeeper) { return false; }
    return match ($thing->audience) {
        'everyone', 'people', 'me' => true,
        'members' => $person->id > 0 && $person->origin === '',
        'followers' => $isKeeper || (bool) array_intersect(['circle_follower', 'circle_friend'], $roles),
        'friends' => $isKeeper || in_array('circle_friend', $roles, true),
        'place' => $isKeeper || in_array('insider', $roles, true),
        'buyers' => $isKeeper || in_array('buyer', $roles, true),
        default => false,
    };
};

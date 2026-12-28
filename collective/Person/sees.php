<?php
namespace Collective;

/**
 * Returns whether a person may see an idea. Find::visible() asks the database the same question for lists.
 *
 *     $post = make('post', ['audience' => 'friends'], ada());
 *     [ada()->sees($post), ben()->sees($post), Person::guest()->sees($post)]  →  [true, false, false]
 *     Link::add(ada()->id, 'follows', ben()->id); Link::add(ben()->id, 'follows', ada()->id);
 *     ben()->sees($post)  →  true
 *     $draft = make('post', ['state' => 'draft'], ada());
 *     [ada()->sees($draft), ben()->sees($draft), olivia()->sees($draft)]  →  [true, false, false]
 *     Link::add(ben()->id, 'writes', $draft->id);
 *     ben()->sees($draft)  →  true
 *     $waiting = make('post', ['state' => 'waiting'], ada());
 *     [ben()->sees($waiting), cora()->sees($waiting)]  →  [false, true]
 *     $album = make('album', ['state' => 'draft'], ada()); $photo = make('photo', ['place' => $album->id], ben());
 *     [$photo->state, ada()->sees($photo), ben()->sees($photo), Person::guest()->sees($photo)]  →  ['away', true, true, false]
 */
return function (Person $person, Idea $idea): bool {
    if (! Pass::reaches($person, $idea)) { return false; } // a program that may see only some things
    if ($person->id && $idea->person === $person->id) { return true; }
    $roles = $person->roles($idea);
    $isKeeper = (bool) array_intersect(['moderator', 'guide', 'host'], $roles);
    $isCoauthor = in_array('coauthor', $roles, true);
    if (in_array($idea->audience, ['me', 'people'], true) && ! $isCoauthor && ! in_array('invited', $roles, true)) { return false; }
    if ($idea->state === 'public' && $idea->published > time()) { return false; }
    if ($idea->state !== 'public') {
        $isKnown = match ($idea->state) {
            'hidden', 'deleted' => $isKeeper,
            'waiting', 'scheduled' => $isKeeper || $isCoauthor,
            'draft' => $isCoauthor,
            // What it is in cannot be seen at the moment: those who write that see it all the same
            'away' => $isKeeper || $isCoauthor || $person->id && $idea->gate && (Idea::get($idea->gate)?->person === $person->id || Link::exists($person->id, 'writes', $idea->gate)),
            default => false,
        };
        if (! $isKnown) { return false; }
    }
    if (! $isKeeper && Rule::all()) {
        // Whoever may not see articles does not see what others say about one, or what is in it
        $strict = array_diff($roles, array_slice($person->rank(), 0, -1));
        $kinds = [$idea->kind, ...array_map(static fn ($id) => (string) Idea::get($id)?->kind, array_unique(array_filter([$idea->gate, $idea->root, $idea->place])))];
        foreach (array_unique($kinds) as $kind) { if (Rule::says('never', $strict, 'see', $kind)) { return false; } }
    }
    // Neither what somebody has made who blocks them, nor what others have said about it or put into it
    foreach ($person->id && ! $isKeeper ? array_unique([$idea->person, $idea->circle ?: $idea->person]) : [] as $other) { if ($other !== $person->id && (Link::exists($other, 'blocks', $person->id) || Link::exists($person->id, 'blocks', $other))) { return false; } }
    if ($isCoauthor) { return true; }
    return match ($idea->audience) {
        'everyone', 'people', 'me' => true,
        '' => ! $idea->id || $idea->state !== 'public', // nobody has chosen yet: then it is for those who write it
        'members' => $person->id > 0 && $person->origin === '',
        'followers' => $isKeeper || (bool) array_intersect(['circle_follower', 'circle_friend'], $roles),
        'friends' => $isKeeper || in_array('circle_friend', $roles, true),
        // A space in a space can be found by the members of both
        'place' => $isKeeper || in_array('insider', $roles, true) || $idea instanceof Space && $idea->place && $person->id && Link::exists($person->id, 'member', $idea->place),
        'buyers' => $isKeeper || in_array('buyer', $roles, true),
        default => false,
    };
};

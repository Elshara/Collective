<?php
namespace Collective;

/**
 * Publishes something new, if the person may do that there: at once, or after somebody has looked at it. $isGiven says
 * that its place follows from what it answers, so that nobody has to be asked whether it may be put there.
 *
 *     $post = Idea::publish(Idea::make('post', ['text' => '<p>Hello</p>'], ada()), ada(), new Outcome(Actions::get('publish')));
 *     [$post->id > 0, $post->state]  →  [true, 'public']
 *     Idea::publish(Idea::make('post', ['text' => 'x', 'audience' => 'place'], ada()), ada(), new Outcome(Actions::get('publish')))  →  throws
 */
return function (Idea $idea, Person $person, Outcome $outcome, bool $isGiven = false, string $state = 'public', int $when = 0): Idea {
    if (! $person->may('publish', $idea)) { throw new Problem($person->id ? t('You are not allowed to post this.') : t('Please sign in first.'), '', $person->id ? 403 : 401); }
    $holder = $idea->place ? Idea::get($idea->place) : null;
    if ($holder && ! $isGiven) {
        if (! $person->may('fill', $holder)) { throw new Problem(t('You cannot post here.'), 'place', 403); }
        if (! $holder->takes($idea->kind)) { throw new Problem(t('“{place}” does not take this.', ['place' => $holder->headline(60)]), 'place'); }
    }
    if ($idea->audience === 'place' && ! Space::around($holder)) { throw new Problem(t('It is not in a space.'), 'audience'); }
    $idea->state = $state === 'draft' ? 'draft' : ($when > time() ? 'scheduled' : 'public');
    if ($when && ($when > time() || in_array('moderator', $person->rank(), true))) { $idea->published = $when; }
    if ($idea->state !== 'draft' && ! $person->may('publish_directly', $idea)) { $idea->state = 'waiting'; $outcome->message = t('Thank you. It appears as soon as somebody has looked at it.'); }
    $idea->save();
    if ($idea->state !== 'draft') { $idea->mentions(); }
    if ($idea->state === 'public' && $holder && ! $holder instanceof Space) { $holder->liven(); }
    return $idea;
};

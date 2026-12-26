<?php
namespace Collective;

/**
 * Publishes something new, if the person may do that there: at once, or after somebody has looked at it. $isGiven says
 * that its place follows from what it answers, so that nobody has to be asked whether it may be put there.
 *
 *     $post = Idea::publish(Idea::make('post', ['text' => '<p>Hello</p>'], ada()), ada(), new Outcome(Actions::get('publish')));
 *     [$post->id > 0, $post->state]  →  [true, 'public']
 *     Idea::publish(Idea::make('post', ['text' => 'x', 'audience' => 'place'], ada()), ada(), new Outcome(Actions::get('publish')))  →  throws
 *
 * It says what has become of it.
 *
 *     $project = make('project', ['title' => 'Pond'], ada());
 *     $say = static fn ($values) => Action::run('publish', null, $values + ['kind' => 'step', 'title' => 'Dig', 'place' => $project->id], ada())->message;
 *     [$say([]), $say(['state' => 'draft']), $say(['audience' => 'me', 'place' => 0]), $say(['kind' => 'post', 'text' => 'Hello', 'place' => 0])]  →  ['Added to “Pond”.', 'Saved as a draft.', 'Saved. Only you can see it.', 'Published.']
 *     str_starts_with($say(['published' => '+2 days']), 'It appears on ')  →  true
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
    if ($idea->state !== 'draft' && ! $person->may('publish_directly', $idea)) { $idea->state = 'waiting'; }
    $idea->save();
    if ($idea->state !== 'draft') { $idea->mentions(); }
    if ($idea->state === 'public' && $holder && ! $holder instanceof Space) { $holder->liven(); }
    // What it says fits what has happened. Whoever adds something to an album hears where it is now
    $outcome->message = match (true) {
        $idea->state === 'waiting' => t('Thank you. It appears as soon as somebody has looked at it.'),
        $idea->state === 'draft' => t('Saved as a draft.'),
        $idea->audience === 'me' => t('Saved. Only you can see it.'),
        $idea->state === 'scheduled' => t('It appears on {time}.', ['time' => Time::date($idea->published)]),
        $holder && ! $isGiven && ! $holder instanceof Space && ! $holder instanceof Person => t('Added to {titles}.', ['titles' => Text::titles([$holder])]),
        default => $outcome->message };
    return $idea;
};

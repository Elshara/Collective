<?php
namespace Collective;

/**
 * Publishes a draft, or something that has been planned for later.
 *
 *     $post = make('post', ['state' => 'draft'], ada());
 *     Action::run('release', $post, [], ada());
 *     [$post->state, $post->published > 0]  →  ['public', true]
 *     Action::run('release', make('post', ['state' => 'draft', 'audience' => 'friends'], ada()), [], ada())->message  →  'Published. Friends can see it.'
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $idea->state = $person->may('publish_directly', $idea) ? 'public' : 'waiting';
    $idea->published = $idea->active = time();
    $idea->_left = null; // the questions are over
    $idea->save();
    $idea->mentions();
    $holder = $idea->place && ! $idea->parent ? Idea::get($idea->place) : null;
    if (in_array($idea->state, ['public', 'away'], true) && $holder && ! $holder instanceof Space) { $holder->receive(); }
    $outcome->message = Idea::arrived($idea, $holder);
    $outcome->go = $idea->landing();
};

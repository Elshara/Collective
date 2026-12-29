<?php
namespace Collective;

/**
 * Publishes a draft, or something that has been planned for later.
 *
 *     $post = make('post', ['state' => 'draft'], ada());
 *     Action::run('release', $post, [], ada());
 *     [$post->state, $post->published > 0]  →  ['public', true]
 *     Action::run('release', make('post', ['state' => 'draft', 'audience' => 'friends'], ada()), [], ada())->message  →  'Published. Friends can see it.'
 *
 * Taken back, it is the draft that it was, with the questions that have been left out:
 *
 *     $draft = make('post', ['state' => 'draft'], ada()); $draft->_left = ['tags']; $draft->save(); Action::run('release', $draft, [], ada());
 *     Action::run('undo', null, ['step' => 'last'], ada());
 *     [Idea::get($draft->id)->state, Idea::get($draft->id)->_left]  →  ['draft', ['tags']]
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $idea->state = $person->may('publish_directly', $idea) ? 'public' : 'waiting';
    $idea->published = $idea->active = time();
    $example = (string) $idea->_example;
    $idea->_left = $idea->_given = $idea->_open = $idea->_example = null; // the questions are over
    $idea->save();
    $idea->mentions();
    $holder = $idea->place && ! $idea->parent ? Idea::get($idea->place) : null;
    if (in_array($idea->state, ['public', 'away'], true) && $holder && ! $holder instanceof Space) { $holder->receive(); }
    $outcome->message = Idea::arrived($idea, $holder);
    $outcome->go = $idea->landing();
    if ($example !== '') { Example::done($example, $idea->id, $outcome); }
};

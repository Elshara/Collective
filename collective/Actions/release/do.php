<?php
namespace Collective;

/**
 * Publishes a draft, or something that has been planned for later.
 *
 *     $post = make('post', ['state' => 'draft'], ada());
 *     Action::run('release', $post, [], ada());
 *     [$post->state, $post->published > 0]  →  ['public', true]
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $thing->state = $person->may('publish_directly', $thing) ? 'public' : 'waiting';
    $thing->published = $thing->active = time();
    $thing->save();
    $thing->mentions();
    $outcome->go = $thing->url();
};

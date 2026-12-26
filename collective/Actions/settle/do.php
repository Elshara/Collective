<?php
namespace Collective;

/**
 * Closes the reports, and shows the idea again if they had hidden it.
 *
 *     $post = make('post', ['state' => 'waiting'], ada()); Link::add(ben()->id, 'reports', $post->id, 'spam');
 *     Action::run('settle', $post, [], cora());
 *     [$post->state, Link::value(ben()->id, 'reports', $post->id)]  →  ['public', 'settled']
 */
return function (Idea $idea): void {
    Db::update('link', ['value' => 'settled'], ['relation' => 'reports', 'target' => $idea->id]);
    if ($idea->state === 'waiting') { $idea->state = 'public'; }
};

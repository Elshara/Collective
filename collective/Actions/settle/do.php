<?php
namespace Collective;

/**
 * Closes the reports, and shows the thing again if they had hidden it.
 *
 *     $post = make('post', ['state' => 'waiting'], ada()); Link::add(ben()->id, 'reports', $post->id, 'spam');
 *     Action::run('settle', $post, [], cora());
 *     [$post->state, Link::value(ben()->id, 'reports', $post->id)]  →  ['public', 'settled']
 */
return function (Thing $thing): void {
    Db::update('link', ['value' => 'settled'], ['relation' => 'reports', 'target' => $thing->id]);
    if ($thing->state === 'waiting') { $thing->state = 'public'; }
};

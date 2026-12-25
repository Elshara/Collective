<?php
namespace Collective;

/**
 * Publishes something that has been waiting.
 *
 *     $post = make('post', ['state' => 'waiting'], ada());
 *     Action::run('approve', $post, [], cora());
 *     $post->state  →  'public'
 *     Action::run('approve', make('post', ['state' => 'waiting'], ada()), [], ada())->isGood()  →  false
 */
return function (Thing $thing): void {
    $thing->state = $thing->published > time() ? 'scheduled' : 'public';
    if ($thing->state === 'public') { $thing->published = $thing->active = time(); }
    $thing->save();
    $thing->mentions();
    foreach (array_unique([$thing->parent, $thing->root]) as $id) { if ($id) { Thing::get($id)?->recount(); } }
};

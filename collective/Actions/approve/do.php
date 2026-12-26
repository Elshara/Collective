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
return function (Idea $idea): void {
    $begun = $idea->kind === 'person' ? $idea->begun : null;
    $idea->begun = null;
    $idea->state = $idea->published > time() ? 'scheduled' : 'public';
    if ($idea->state === 'public') { $idea->published = $idea->active = time(); }
    $idea->save();
    $idea->mentions();
    foreach (array_unique([$idea->parent, $idea->root]) as $id) { if ($id) { Idea::get($id)?->recount(); } }
    // What somebody wanted to say before they were let in
    if ($begun) { Action::resume($begun, $idea, new Outcome(Actions::get('approve'))); }
};

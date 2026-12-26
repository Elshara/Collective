<?php
namespace Collective;

/**
 * Shows an idea again.
 *
 *     $post = make('post', ['state' => 'draft'], ada());
 *     Action::run('delete', $post, [], ada()); Action::run('restore', $post, [], ada());
 *     [$post->state, $post->deleted]  →  ['draft', null]
 */
return function (Idea $idea): void {
    $idea->state = in_array($idea->before, ['draft', 'waiting', 'scheduled'], true) ? $idea->before : 'public';
    $idea->before = $idea->deleted = $idea->by = $idea->why = null;
    $idea->save();
    foreach (array_unique([$idea->parent, $idea->root]) as $id) { if ($id) { Idea::get($id)?->recount(); } }
};

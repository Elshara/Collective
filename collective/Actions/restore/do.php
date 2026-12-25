<?php
namespace Collective;

/**
 * Shows a thing again.
 *
 *     $post = make('post', ['state' => 'draft'], ada());
 *     Action::run('delete', $post, [], ada()); Action::run('restore', $post, [], ada());
 *     [$post->state, $post->deleted]  →  ['draft', null]
 */
return function (Thing $thing): void {
    $thing->state = in_array($thing->before, ['draft', 'waiting', 'scheduled'], true) ? $thing->before : 'public';
    $thing->before = $thing->deleted = $thing->by = $thing->why = null;
    $thing->save();
    foreach (array_unique([$thing->parent, $thing->root]) as $id) { if ($id) { Thing::get($id)?->recount(); } }
};

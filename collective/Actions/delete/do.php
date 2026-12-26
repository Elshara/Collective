<?php
namespace Collective;

/**
 * Puts an idea into the bin.
 *
 *     $post = make('post', [], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ben())->made;
 *     Action::run('delete', $reply, [], ben());
 *     [$reply->state, $post->replies]  →  ['deleted', 0]
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $idea->before = $idea->state;
    $idea->state = 'deleted';
    $idea->deleted = time();
    $idea->by = $person->id;
    $idea->save();
    foreach (array_unique([$idea->parent, $idea->root]) as $id) { if ($id) { Idea::get($id)?->recount(); } }
    $outcome->go = $idea->root ? Idea::get($idea->root)?->url() : ($idea->place ? Idea::get($idea->place)?->url() : '/' . $idea->word()->address);
};

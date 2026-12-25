<?php
namespace Collective;

/**
 * Puts a thing into the bin.
 *
 *     $post = make('post', [], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ben())->made;
 *     Action::run('delete', $reply, [], ben());
 *     [$reply->state, $post->replies]  →  ['deleted', 0]
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $thing->before = $thing->state;
    $thing->state = 'deleted';
    $thing->deleted = time();
    $thing->by = $person->id;
    $thing->save();
    foreach (array_unique([$thing->parent, $thing->root]) as $id) { if ($id) { Thing::get($id)?->recount(); } }
    $outcome->go = $thing->root ? Thing::get($thing->root)?->url() : ($thing->place ? Thing::get($thing->place)?->url() : '/' . $thing->word()->address);
};

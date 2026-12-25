<?php
namespace Collective;

/**
 * Moves a thing, together with its answers.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'contents' => 'insiders'], ada());
 *     $post = make('post', [], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ada())->made;
 *     Action::run('move', $post, ['place' => $space->id], ada());
 *     [$post->place === $space->id, $post->audience]  →  [true, 'place']
 *     Db::row('SELECT place, audience FROM {thing} WHERE id = ?', [$reply->id]) == ['place' => $space->id, 'audience' => 'place']  →  true
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $thing->place = (int) ($values['place'] ?? 0);
    $thing->save();
    Db::update('thing', ['place' => $thing->place, 'audience' => $thing->audience], ['root' => $thing->id]);
    foreach (Db::column('SELECT id FROM {thing} WHERE root = ?', [$thing->id]) as $id) { Thing::known((int) $id, false); }
    $outcome->go = $thing->url();
};

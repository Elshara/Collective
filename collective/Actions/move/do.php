<?php
namespace Collective;

/**
 * Moves a thing, together with everything that is in it and what was said about it. In an album, a folder or another thing,
 * it is seen by those who see that. In a space, nobody sees it who could not see it before, nor more people than the space
 * allows.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'contents' => 'insiders'], ada());
 *     $post = make('post', [], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ada())->made;
 *     Action::run('move', $post, ['place' => $space->id], ada());
 *     [$post->place === $space->id, $post->audience]  →  [true, 'place']
 *     Db::row('SELECT place, audience FROM {thing} WHERE id = ?', [$reply->id]) == ['place' => $space->id, 'audience' => 'place']  →  true
 *     $outcome = Action::run('move', $post, ['place' => ''], ada());
 *     [$post->place, $post->audience, $outcome->message]  →  [0, 'me', 'Moved. Now only you can see it; you can change that when you edit it.']
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada()); $photo = make('photo', [], ada());
 *     Action::run('move', $photo, ['place' => $album->id], ada());
 *     [$photo->audience, $photo->gate === $album->id]  →  ['friends', true]
 *     Action::run('move', make('post', [], ada()), ['place' => $album->id], ada())->problems['place']  →  '“Summer” does not take this.'
 */
return function (Thing $thing, array $values, Person $person, Outcome $outcome): void {
    $before = $thing->audience;
    $thing->place = (int) ($values['place'] ?? 0);
    $holder = Thing::get($thing->place);
    if ($holder && ! $holder->takes($thing->kind)) { throw new Problem(t('“{place}” does not take this.', ['place' => $holder->headline(60)]), 'place'); }
    if ($holder && ! $holder instanceof Space && $before !== 'me') { $thing->audience = ''; }
    $thing->save();
    if ($thing->audience === 'me' && $before !== 'me') { $outcome->message = t('Moved. Now only you can see it; you can change that when you edit it.'); }
    $outcome->go = $thing->url();
};

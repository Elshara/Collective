<?php
namespace Collective;

/**
 * Moves an idea, together with everything that is in it and what was said about it. See Idea/putInto.php.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'contents' => 'insiders'], ada());
 *     $post = make('post', [], ada()); $reply = Action::run('reply', $post, ['text' => 'x'], ada())->made;
 *     Action::run('move', $post, ['place' => $space->id], ada());
 *     [$post->place === $space->id, $post->audience]  →  [true, 'place']
 *     Db::row('SELECT place, audience FROM {idea} WHERE id = ?', [$reply->id]) == ['place' => $space->id, 'audience' => 'place']  →  true
 *     $outcome = Action::run('move', $post, ['place' => ''], ada());
 *     [$post->place, $post->audience, $outcome->message]  →  [0, 'me', 'Moved. Now only you can see it; you can change that when you edit it.']
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada()); $photo = make('photo', [], ada());
 *     Action::run('move', $photo, ['place' => $album->id], ada());
 *     [$photo->audience, $photo->gate === $album->id]  →  ['friends', true]
 *     Action::run('move', make('post', [], ada()), ['place' => $album->id], ada())->problems['place']  →  '“Summer” does not take this.'
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $note = $idea->putInto(Idea::get((int) ($values['place'] ?? 0)));
    if ($note !== '') { $outcome->message = t('Moved.') . ' ' . $note; }
    $outcome->go = $idea->url();
};

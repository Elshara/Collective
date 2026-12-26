<?php
namespace Collective;

/**
 * Puts an idea into another one, together with everything that is in it and what was said about it; without one, it is on
 * the page of its author. In an album, a folder or another idea, it is seen by those who see that. In a space, nobody sees
 * it who could not see it before, nor more people than the space allows. If hardly anybody can see it any more, a sentence
 * is returned that says so.
 *
 *     $album = make('album', ['title' => 'Summer', 'audience' => 'friends'], ada()); $photo = make('photo', [], ada());
 *     [$photo->putInto($album), $photo->place === $album->id, $photo->audience]  →  ['', true, 'friends']
 *     [$photo->putInto(null), $photo->place, $photo->audience]  →  ['', 0, 'friends']
 *     make('post', [], ada())->putInto($album)  →  throws
 *     $post = make('post', ['place' => make('space', ['contents' => 'insiders'], ada())->id], ada());
 *     Person::current(ada());
 *     $post->putInto(null)  →  'Now only you can see it; you can change that when you edit it.'
 */
return function (Idea $idea, ?Idea $holder): string {
    if ($holder && ! $holder->takes($idea->kind)) { throw new Problem(t('“{place}” does not take this.', ['place' => $holder->headline(60)]), 'place'); }
    $before = $idea->audience;
    $idea->place = (int) $holder?->id;
    if ($holder && ! $holder instanceof Space && $before !== 'me') { $idea->audience = ''; }
    $idea->save();
    // Nobody needs to point to what is in it
    if ($holder) { Link::remove($holder->id, 'holds', $idea->id); }
    if ($idea->audience !== 'me' || $before === 'me') { return ''; }
    return $idea->person === Person::current()->id ? t('Now only you can see it; you can change that when you edit it.') : t('Now only {name} can see it.', ['name' => $idea->author()->title]);
};

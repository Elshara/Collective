<?php
namespace Collective;

/**
 * Returns the fields that are asked about an idea: where it is, and after what has been said about it already.
 *
 *     $album = make('album'); $photo = make('photo', ['place' => $album->id]);
 *     [Field::of($photo)['audience']->holder === $album->id, Field::of(make('photo'))['audience']->holder]  →  [true, null]
 *     $page = make('page', [], olivia());
 *     $button = make('action', ['place' => $page->id, 'does' => 'keep'], olivia());
 *     [isset(Field::of($button)['kinds']), isset(Field::of(make('action', ['does' => 'keep'], olivia()))['kinds'])]  →  [false, true]
 *
 * What is about to be changed counts already.
 *
 *     [Field::of($button)['opens']->icons, isset(Field::of($button, ['does' => 'open'])['opens']->icons['elsewhere'])]  →  [null, true]
 */
return function (Idea $idea, array $values = []): array {
    return Field::askedIn($idea->kind, Idea::get($idea->place), $values + ['title' => $idea->title, 'text' => $idea->text] + $idea->data);
};

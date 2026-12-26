<?php
namespace Collective;

/**
 * Whatever is in an album, a folder, a course or another idea has an order that its keeper can change. A space and the page
 * of a person have none.
 *
 *     $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ben());
 *     [Action::fits(Actions::get('arrange'), $photo, ada()), Action::fits(Actions::get('arrange'), $photo, ben()), Action::fits(Actions::get('arrange'), make('photo'), ada())]  →  [true, false, false]
 *     $post = make('post', [], ada()); $folder = make('folder', ['place' => $post->id], ada());
 *     [Action::fits(Actions::get('arrange'), $folder, ada()), Action::fits(Actions::get('arrange'), make('post', ['place' => make('space', [], ada())->id], ada()), ada())]  →  [true, false]
 */
return function (Idea $idea, Person $person, array $values = []): bool {
    $holder = Idea::get((int) ($values['in'] ?? 0) ?: $idea->place);
    return $holder && ! $holder instanceof Space && ! $holder instanceof Person && $person->id && $person->may('edit', $holder);
};

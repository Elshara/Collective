<?php
namespace Collective;

/**
 * Takes an idea out of an album, a folder or another idea. It moves up, or it stays where it is if it was only pointed to.
 *
 *     $album = make('album', ['title' => 'Summer'], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $outcome = Action::run('take_out', $photo, [], ada());
 *     [$photo->place, $outcome->message]  →  [0, 'Taken out of “Summer”.']
 *     $album->add($photo);
 *     Action::run('take_out', $photo, ['in' => $album->id], ada())->done === [$photo->id]  →  true
 *     Action::run('take_out', $photo, ['in' => $album->id], ada())->done  →  []
 */
return function (Idea $idea, array $values, Person $person, Outcome $outcome): void {
    $holder = Idea::get((int) ($values['in'] ?? 0) ?: $idea->place);
    $note = $holder->takeOut($idea);
    $outcome->message = trim(t('Taken out of {titles}.', ['titles' => Text::titles([$holder])]) . ' ' . $note);
};

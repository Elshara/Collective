<?php
namespace Collective;

/**
 * Whoever may change an album, a folder or another idea can take something out of it, and so can the author of what is in
 * there. "in" says out of what; usually it is where the idea lives.
 *
 *     $out = Actions::get('take_out'); $album = make('album', [], ada()); $photo = make('photo', ['place' => $album->id], ben());
 *     [Action::fits($out, $photo, ada()), Action::fits($out, $photo, ben()), Action::fits($out, $photo, person_called('dan'))]  →  [true, true, false]
 *     $list = make('collection', [], ada()); $list->add($photo);
 *     [Action::fits($out, $photo, ada(), ['in' => $list->id]), Action::fits($out, make('photo'), ada(), ['in' => $list->id])]  →  [true, false]
 *
 * A step lives in a project and nowhere else: it can only be moved into another one.
 *
 *     Action::fits($out, make('step', ['place' => make('project')->id]), ada())  →  false
 */
return function (Idea $idea, Person $person, array $values = []): bool {
    $holder = Idea::get((int) ($values['in'] ?? 0) ?: $idea->place);
    if (! $holder || ! $person->id || $holder instanceof Space || $holder instanceof Person) { return false; }
    $isIn = $idea->place === $holder->id && ! $idea->parent;
    if ($isIn ? (bool) $idea->word()->places : ! Link::exists($holder->id, 'holds', $idea->id)) { return false; }
    return $idea->person === $person->id || $person->may('edit', $holder);
};

<?php
namespace Collective;

/**
 * Returns what an idea is, and where or by whom, to tell apart what has the same title.
 *
 *     $space = make('space', ['title' => 'Gardeners'], ada()); $album = make('album', ['title' => 'Slugs', 'place' => $space->id], ada());
 *     [$album->context(), $space->context(), make('folder', [], ada())->context()]  →  ['Album · Gardeners', 'Space', 'Folder · Ada']
 *     Person::current(ada());
 *     make('folder', [], ada())->context()  →  'Folder'
 */
return function (Idea $idea): string {
    $person = Person::current();
    $holder = $idea->place ? Idea::get($idea->place) : null;
    $where = $holder && $person->sees($holder) ? $holder->headline(40) : ($idea instanceof Space || $idea instanceof Person || $idea->person === $person->id ? '' : $idea->author()->title);
    return $idea->word()->called('One') . ($where === '' ? '' : " · $where");
};

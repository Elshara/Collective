<?php
namespace Collective;

/**
 * Returns the space in which something is, even if it is in a folder in an album of that space, or
 * the space itself.
 *
 *     $space = make('space', ['title' => 'Gardeners']); $album = make('album', ['place' => $space->id]); $photo = make('photo', ['place' => $album->id]);
 *     Space::around($photo)->id === $space->id  →  true
 *     Space::around($space)->id === $space->id  →  true
 *     Space::around(make('photo'))  →  null
 */
return function (?Thing $thing): ?Space {
    if (! $thing || $thing instanceof Space) { return $thing; }
    foreach ($thing->above() as $one) { if ($one instanceof Space) { return $one; } }
    return null;
};

<?php
namespace Collective;

/**
 * Returns the space in which something is, even if it is in an album of that space, or the space itself.
 *
 *     $space = make('space', ['title' => 'Gardeners']); $album = make('album', ['place' => $space->id]); $photo = make('photo', ['place' => $album->id]);
 *     Space::around($photo)->id === $space->id  →  true
 *     Space::around($space)->id === $space->id  →  true
 *     Space::around(make('photo'))  →  null
 */
return function (?Thing $thing): ?Space {
    for ($steps = 0; $thing && $steps < 10; $steps++) {
        if ($thing instanceof Space) { return $thing; }
        $thing = $thing->place && $thing->place !== $thing->id ? Thing::get($thing->place) : null;
    }
    return null;
};

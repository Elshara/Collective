<?php
namespace Collective;

/**
 * Returns the numbers of the ideas in an idea that hold something themselves, at every depth: the albums in a folder, a
 * photo with an album attached to it ...
 *
 *     $folder = make('folder'); $album = make('album', ['place' => $folder->id]); $photo = make('photo', ['place' => $album->id]); make('album', ['place' => $folder->id]);
 *     $folder->holders() === [$album->id]  →  true
 *     $photo->holders()  →  []
 */
return function (Idea $idea): array {
    $all = [];
    for ($level = [$idea->id], $depth = 0; $level && $depth < 50 && count($all) < 5000; $depth++) {
        $next = [];
        foreach (array_chunk($level, 500) as $part) { array_push($next, ...array_map('intval', Db::column('SELECT DISTINCT c.place FROM {idea} c JOIN {idea} h ON h.id = c.place WHERE h.place IN (' . Db::marks($part) . ') ORDER BY c.place', $part))); }
        $level = array_values(array_diff(array_unique($next), $all, [$idea->id]));
        array_push($all, ...$level);
    }
    return $all;
};

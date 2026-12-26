<?php
namespace Collective;

/**
 * Takes an idea out of another one. What that only pointed to stays where it is. What was in it moves up: into the nearest
 * idea around it that takes something like it, or onto the page of its author. Returns null if it was not in there, or else
 * what there is to say about it, as in putInto.php.
 *
 *     $folder = make('folder', [], ada()); $album = make('album', ['place' => $folder->id], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     [$album->takeOut($photo), $photo->place === $folder->id]  →  ['', true]
 *     [$folder->takeOut($photo), $photo->place, $folder->takeOut($photo)]  →  ['', 0, null]
 *     $list = make('collection'); $list->add($photo);
 *     [$list->takeOut($photo), $list->held()]  →  ['', []]
 */
return function (Idea $idea, Idea $other): ?string {
    $wasThere = Link::remove($idea->id, 'holds', $other->id);
    if ($other->place !== $idea->id || $other->parent) { return $wasThere ? '' : null; }
    $above = null;
    foreach ($idea->above() as $one) { if ($one->takes($other->kind)) { $above = $one; break; } }
    return $other->putInto($above);
};

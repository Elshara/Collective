<?php
namespace Collective;

/**
 * Returns whether ideas of a certain kind can be put into this one.
 *
 *     $album = make('album');
 *     [$album->takes('photo'), $album->takes('post'), $album->takes('album')]  →  [true, false, true]
 *     make('folder')->takes('post')  →  true
 *     make('project')->takes('step')  →  true
 */
return function (Idea $idea, string $kind): bool {
    return in_array($kind, $idea->holds(), true);
};

<?php
namespace Collective;

/**
 * Returns whether things of a certain kind can be put into this one.
 *
 *     $album = make('album');
 *     [$album->takes('photo'), $album->takes('post'), $album->takes('album')]  →  [true, false, true]
 *     make('folder')->takes('post')  →  true
 *     make('project')->takes('step')  →  true
 */
return function (Thing $thing, string $kind): bool {
    return in_array($kind, $thing->holds(), true);
};

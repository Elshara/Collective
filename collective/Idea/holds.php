<?php
namespace Collective;

/**
 * Returns the names of the kinds that can be put into an idea. An album takes photos, a course lessons, a space what it
 * offers; and albums, folders, projects and the like can be attached to everything. With $isPointedTo, those to which it can
 * point while they stay where they are. See Kind/holds.php.
 *
 *     in_array('photo', make('album')->holds(), true)  →  true
 *     [in_array('photo', make('post')->holds(), true), in_array('album', make('post')->holds(), true), in_array('folder', ada()->holds(), true)]  →  [false, true, true]
 *     $space = make('space', ['offers' => ['post']]);
 *     [in_array('post', $space->holds(), true), in_array('photo', $space->holds(), true), in_array('album', $space->holds(), true)]  →  [true, false, true]
 */
return function (Idea $idea, bool $isPointedTo = false): array {
    $own = $idea instanceof Space || $idea instanceof Person ? array_keys(Kind::used($idea)) : [];
    return array_values(array_unique([...$own, ...Kind::holds($idea->word(), $isPointedTo)]));
};

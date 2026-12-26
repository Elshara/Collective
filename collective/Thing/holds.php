<?php
namespace Collective;

/**
 * Returns the names of the kinds that can be put into a thing. An album takes photos, a course lessons, a space what it
 * offers; and albums, folders, projects and the like can be attached to everything. See Kind/holds.php.
 *
 *     in_array('photo', make('album')->holds(), true)  →  true
 *     [in_array('photo', make('post')->holds(), true), in_array('album', make('post')->holds(), true), in_array('folder', ada()->holds(), true)]  →  [false, true, true]
 *     $space = make('space', ['offers' => ['post']]);
 *     [in_array('post', $space->holds(), true), in_array('photo', $space->holds(), true), in_array('album', $space->holds(), true)]  →  [true, false, true]
 */
return function (Thing $thing): array {
    $own = $thing instanceof Space || $thing instanceof Person ? array_keys(Kind::used($thing)) : [];
    return array_values(array_unique([...$own, ...Kind::holds($thing->word())]));
};

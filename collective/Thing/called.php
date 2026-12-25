<?php
namespace Collective;

/**
 * Returns the thing of the given kind that has an address of its own: a person, a space, a tag, a kind of content.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners']);
 *     Thing::called('space', 'Gardeners')->id === $space->id  →  true
 *     Thing::called('person', 'gardeners')  →  null
 */
return function (string $kind, string $name): ?Thing {
    if ($name === '') { return null; }
    $row = Db::row('SELECT * FROM {thing} WHERE name = ? AND kind = ? ORDER BY id LIMIT 1', [mb_substr($name, 0, 190), $kind]);
    return $row ? Thing::from($row) : null;
};

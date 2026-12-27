<?php
namespace Collective;

/**
 * Returns the idea of the given kind that has an address of its own: a person, a space, a tag, a kind of content. One that
 * has been deleted is only returned as long as no other has its address.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners']);
 *     Idea::called('space', 'Gardeners')->id === $space->id  →  true
 *     Idea::called('person', 'gardeners')  →  null
 *     $space->state = 'deleted'; $space->save(); $new = make('space', ['name' => 'gardeners']);
 *     Idea::called('space', 'gardeners')->id === $new->id  →  true
 */
return function (string $kind, string $name): ?Idea {
    if ($name === '') { return null; }
    $row = Db::row('SELECT * FROM {idea} WHERE name = ? AND kind = ? ORDER BY CASE WHEN state = \'deleted\' THEN 1 ELSE 0 END, id LIMIT 1', [mb_substr($name, 0, 190), $kind]);
    return $row ? Idea::from($row) : null;
};

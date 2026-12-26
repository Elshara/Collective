<?php
namespace Collective;

/**
 * Returns the idea of the given kind that has an address of its own: a person, a space, a tag, a kind of content.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'name' => 'gardeners']);
 *     Idea::called('space', 'Gardeners')->id === $space->id  →  true
 *     Idea::called('person', 'gardeners')  →  null
 */
return function (string $kind, string $name): ?Idea {
    if ($name === '') { return null; }
    $row = Db::row('SELECT * FROM {idea} WHERE name = ? AND kind = ? ORDER BY id LIMIT 1', [mb_substr($name, 0, 190), $kind]);
    return $row ? Idea::from($row) : null;
};

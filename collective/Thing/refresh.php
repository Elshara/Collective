<?php
namespace Collective;

/**
 * Reads a thing again, after something else may have changed it.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     Db::exec("UPDATE {thing} SET title = 'Tulips', data = '{\"warning\":\"x\"}' WHERE id = $post->id");
 *     [$post->title, $post->refresh()->title, $post->warning]  →  ['Roses', 'Tulips', 'x']
 */
return function (Thing $thing): Thing {
    $row = $thing->id ? Db::row('SELECT * FROM {thing} WHERE id = ?', [$thing->id]) : null;
    if (! $row) { return $thing; }
    foreach (array_intersect_key($row, Thing::COLUMNS) as $name => $value) { $thing->$name = $value; }
    $thing->data = (array) json_decode((string) $row['data'], true);
    return $thing;
};

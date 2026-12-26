<?php
namespace Collective;

/**
 * Reads an idea again, after something else may have changed it.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     Db::exec("UPDATE {idea} SET title = 'Tulips', data = '{\"warning\":\"x\"}' WHERE id = $post->id");
 *     [$post->title, $post->refresh()->title, $post->warning]  →  ['Roses', 'Tulips', 'x']
 */
return function (Idea $idea): Idea {
    $row = $idea->id ? Db::row('SELECT * FROM {idea} WHERE id = ?', [$idea->id]) : null;
    if (! $row) { return $idea; }
    foreach (array_intersect_key($row, Idea::COLUMNS) as $name => $value) { $idea->$name = $value; }
    $idea->data = (array) json_decode((string) $row['data'], true);
    return $idea;
};

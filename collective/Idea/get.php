<?php
namespace Collective;

/**
 * Returns the idea with the given number, or null.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     Idea::get($post->id)->title  →  'Roses'
 *     Idea::get(123456789)  →  null
 */
return function (int $id): ?Idea {
    if ($id < 1) { return null; }
    if ($known = Idea::known($id)) { return $known; }
    $row = Db::row('SELECT * FROM {idea} WHERE id = ?', [$id]);
    return $row ? Idea::from($row) : null;
};

<?php
namespace Collective;

/**
 * Returns the thing with the given number, or null.
 *
 *     $post = make('post', ['title' => 'Roses']);
 *     Thing::get($post->id)->title  →  'Roses'
 *     Thing::get(123456789)  →  null
 */
return function (int $id): ?Thing {
    if ($id < 1) { return null; }
    if ($known = Thing::known($id)) { return $known; }
    $row = Db::row('SELECT * FROM {thing} WHERE id = ?', [$id]);
    return $row ? Thing::from($row) : null;
};

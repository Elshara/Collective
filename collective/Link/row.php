<?php
namespace Collective;

/**
 * Returns what the data base says about a connection, or null if there is none.
 *
 *     $post = make('post'); Link::add(ada()->id, 'likes', $post->id, '👍');
 *     Link::row(ada()->id, 'likes', $post->id)  →  ['value' => '👍', 'number' => null, 'data' => null]
 *     Link::row(ben()->id, 'likes', $post->id)  →  null
 */
return function (int $source, string $relation, int $target): ?array {
    return Db::row('SELECT value, number, data FROM {link} WHERE source = ? AND relation = ? AND target = ?', [$source, $relation, $target]) ?: null;
};

<?php
namespace Collective;

/**
 * Returns how many things are connected to a thing, by value: how many people have reacted, and how.
 *
 *     $post = make('post');
 *     Link::add(ada()->id, 'likes', $post->id, '👍'); Link::add(ben()->id, 'likes', $post->id, '👍'); Link::add(cora()->id, 'likes', $post->id, '🎉');
 *     Link::count($post->id, 'likes')  →  ['👍' => 2, '🎉' => 1]
 */
return function (int $target, string $relation): array {
    return array_map('intval', Db::pairs('SELECT value, COUNT(*) FROM {link} WHERE target = ? AND relation = ? GROUP BY value ORDER BY COUNT(*) DESC, value', [$target, $relation]));
};

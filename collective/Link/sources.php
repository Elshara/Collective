<?php
namespace Collective;

/**
 * Returns the numbers of all things that are connected to a thing, the newest connection first.
 *
 *     $post = make('post');
 *     Link::add(ada()->id, 'likes', $post->id, '👍'); Link::add(ben()->id, 'likes', $post->id, '🎉');
 *     Link::sources($post->id, 'likes')  →  [ben()->id, ada()->id]
 *     Link::sources($post->id, 'likes', 10, '👍')  →  [ada()->id]
 */
return function (int $target, string $relation, int $most = 5000, ?string $value = null): array {
    return array_map('intval', Db::column('SELECT source FROM {link} WHERE target = ? AND relation = ?' . ($value === null ? '' : ' AND value = ?') . ' ORDER BY created DESC, id DESC LIMIT ' . $most,
        array_merge([$target, $relation], $value === null ? [] : [$value])));
};

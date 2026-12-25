<?php
namespace Collective;

/**
 * Returns whether two things are connected in this way.
 *
 *     $post = make('post');
 *     Link::exists(ada()->id, 'likes', $post->id)  →  false
 *     Link::add(ada()->id, 'likes', $post->id);
 *     Link::exists(ada()->id, 'likes', $post->id)  →  true
 */
return function (int $source, string $relation, int $target): bool {
    return $source && $target && Link::value($source, $relation, $target) !== null;
};

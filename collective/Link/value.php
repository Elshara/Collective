<?php
namespace Collective;

/**
 * Returns the value of a connection, an empty text if it has none, or null if the two things are not connected.
 *
 *     $post = make('post');
 *     Link::value(ada()->id, 'likes', $post->id)  →  null
 *     Link::add(ada()->id, 'likes', $post->id);
 *     Link::value(ada()->id, 'likes', $post->id)  →  ''
 */
return function (int $source, string $relation, int $target): ?string {
    $known = Link::known($source, $target);
    if ($known !== null) { return $known[$relation] ?? null; }
    $value = Db::value('SELECT value FROM {link} WHERE source = ? AND relation = ? AND target = ?', [$source, $relation, $target]);
    return $value === null || $value === false ? null : (string) $value;
};

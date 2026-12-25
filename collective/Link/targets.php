<?php
namespace Collective;

/**
 * Returns the numbers of all things to which a thing is connected, the newest connection first.
 *
 *     $a = make('post'); $b = make('post');
 *     Link::add(ben()->id, 'saves', $a->id); Link::add(ben()->id, 'saves', $b->id);
 *     Link::targets(ben()->id, 'saves')  →  [$b->id, $a->id]
 *     Link::targets(ben()->id, 'saves', 1)  →  [$b->id]
 */
return function (int $source, string $relation, int $most = 5000): array {
    return array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation = ? ORDER BY created DESC, id DESC LIMIT ' . $most, [$source, $relation]));
};

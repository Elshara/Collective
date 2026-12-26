<?php
namespace Collective;

/**
 * Returns the numbers of the things that are in an album, a course or a collection, in their order.
 *
 *     $album = make('album', ['title' => 'A'], ada());
 *     $one = make('photo', ['title' => '1', 'place' => $album->id, 'position' => 2], ada()); $two = make('photo', ['title' => '2', 'place' => $album->id, 'position' => 1], ada());
 *     $album->held() === [$two->id, $one->id]  →  true
 *     $collection = make('collection', ['title' => 'C'], ada()); Link::add($collection->id, 'holds', $one->id, '', 1);
 *     [$collection->held() === [$one->id], $one->held()]  →  [true, []]
 */
return function (Thing $thing): array {
    $word = $thing->word();
    if ($word->collects_links) { return array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'holds\' ORDER BY number, created, id LIMIT 5000', [$thing->id])); }
    if (! $word->holds) { return []; }
    $inside = Thing::many(array_map('intval', Db::column('SELECT id FROM {thing} WHERE place = ? AND parent = 0 AND state <> \'deleted\' ORDER BY id LIMIT 5000', [$thing->id])));
    uasort($inside, static fn ($a, $b) => [$a->position ?? PHP_INT_MAX, $a->id] <=> [$b->position ?? PHP_INT_MAX, $b->id]);
    return array_values(array_map(static fn ($one) => $one->id, $inside));
};

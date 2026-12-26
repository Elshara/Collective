<?php
namespace Collective;

/**
 * Returns the numbers of the things that are in a thing, in their order: what has been put into it, and what a collection
 * points to. What is in a space or on the page of a person has no order of its own, and there is no end to it.
 *
 *     $album = make('album', ['title' => 'A'], ada());
 *     $one = make('photo', ['title' => '1', 'place' => $album->id, 'position' => 2], ada()); $two = make('photo', ['title' => '2', 'place' => $album->id, 'position' => 1], ada());
 *     $album->held() === [$two->id, $one->id]  →  true
 *     $collection = make('collection', ['title' => 'C'], ada()); Link::add($collection->id, 'holds', $one->id, '', 1);
 *     [$collection->held() === [$one->id], $one->held()]  →  [true, []]
 */
return function (Thing $thing): array {
    if ($thing instanceof Space || $thing instanceof Person || ! $thing->id) { return []; }
    $linked = array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'holds\' ORDER BY number, created, id LIMIT 5000', [$thing->id]));
    $places = Db::all('SELECT t.id, p.number FROM {thing} t LEFT JOIN {thing_value} p ON p.thing = t.id AND p.field = \'position\' AND p.position = 0 WHERE t.place = ? AND t.parent = 0 AND t.state <> \'deleted\' ORDER BY COALESCE(p.number, 1000000), t.id LIMIT 5000', [$thing->id]);
    return array_values(array_unique([...array_map(static fn ($row) => (int) $row['id'], $places), ...$linked]));
};

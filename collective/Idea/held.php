<?php
namespace Collective;

/**
 * Returns the numbers of the ideas that are in an idea, in their order: what has been put into it, and what it points to.
 *
 *     $album = make('album', ['title' => 'A'], ada());
 *     $one = make('photo', ['title' => '1', 'place' => $album->id, 'position' => 2], ada()); $two = make('photo', ['title' => '2', 'place' => $album->id, 'position' => 1], ada());
 *     $album->held() === [$two->id, $one->id]  →  true
 *     $collection = make('collection', ['title' => 'C'], ada()); Link::add($collection->id, 'holds', $one->id, '', 1);
 *     [$collection->held() === [$one->id], $one->held()]  →  [true, []]
 */
return function (Idea $idea): array {
    return array_keys($idea->ranks());
};

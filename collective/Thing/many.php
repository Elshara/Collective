<?php
namespace Collective;

/**
 * Returns several things in the order of their numbers in the list: id => Thing. Those that do not exist are left out.
 *
 *     $a = make('post', ['title' => 'A']); $b = make('post', ['title' => 'B']);
 *     array_map(fn ($thing) => $thing->title, array_values(Thing::many([$b->id, 99999999, $a->id])))  →  ['B', 'A']
 */
return function (array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $missing = array_values(array_filter($ids, static fn ($id) => ! Thing::known($id)));
    foreach (array_chunk($missing, 500) as $part) {
        foreach (Db::all('SELECT * FROM {thing} WHERE id IN (' . Db::marks($part) . ')', $part) as $row) { Thing::from($row); }
    }
    $things = [];
    foreach ($ids as $id) { if ($thing = Thing::known($id)) { $things[$id] = $thing; } }
    return $things;
};

<?php
namespace Collective;

/**
 * Returns several ideas in the order of their numbers in the list: id => Idea. Those that do not exist are left out.
 *
 *     $a = make('post', ['title' => 'A']); $b = make('post', ['title' => 'B']);
 *     array_map(fn ($idea) => $idea->title, array_values(Idea::many([$b->id, 99999999, $a->id])))  →  ['B', 'A']
 */
return function (array $ids): array {
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
    $missing = array_values(array_filter($ids, static fn ($id) => ! Idea::known($id)));
    foreach (array_chunk($missing, 500) as $part) {
        foreach (Db::all('SELECT * FROM {idea} WHERE id IN (' . Db::marks($part) . ')', $part) as $row) { Idea::from($row); }
    }
    $ideas = [];
    foreach ($ids as $id) { if ($idea = Idea::known($id)) { $ideas[$id] = $idea; } }
    return $ideas;
};

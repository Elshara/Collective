<?php
namespace Collective;

/**
 * Returns what there is to take along: kind => number.
 *
 *     make('post', [], ada()); make('post', [], ada()); make('photo', [], ada()); make('post', [], ben());
 *     array_intersect_key(Export::kinds(ada(), ['what' => 'mine']), ['post' => 0, 'photo' => 0])  →  ['post' => 2, 'photo' => 1]
 */
return static function (Person $person, array $choice): array {
    if (isset($choice['view'])) {
        $counts = [];
        foreach (array_chunk(Export::ids($person, $choice), 1000) as $part) { foreach (Db::pairs('SELECT kind, COUNT(*) FROM {thing} WHERE id IN (' . Db::marks($part) . ') GROUP BY kind', $part) as $kind => $count) { $counts[$kind] = ($counts[$kind] ?? 0) + (int) $count; } }
    } else {
        [$where, $values] = Export::where($person, $choice);
        $counts = array_map('intval', Db::pairs("SELECT t.kind, COUNT(*) FROM {thing} t WHERE $where GROUP BY t.kind", $values));
    }
    arsort($counts);
    return $counts;
};

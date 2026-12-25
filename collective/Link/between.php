<?php
namespace Collective;

/**
 * Returns what a person has done with each of several things: thing => relation => value. With this, a list can show which
 * actions have been used, with a single question to the database.
 *
 *     $a = make('post'); $b = make('post');
 *     Link::add(ada()->id, 'likes', $a->id, '👍'); Link::add(ada()->id, 'saves', $a->id);
 *     Link::between(ada()->id, [$a->id, $b->id])  →  [$a->id => ['likes' => '👍', 'saves' => ''], $b->id => []]
 */
return function (int $person, array $things): array {
    $links = array_fill_keys(array_map('intval', $things), []);
    foreach ($person ? array_chunk(array_keys($links), 500) : [] as $part) {
        foreach (Db::all('SELECT target, relation, value FROM {link} WHERE source = ? AND target IN (' . Db::marks($part) . ') ORDER BY id', array_merge([$person], $part)) as $row) {
            $links[(int) $row['target']][$row['relation']] = $row['value'];
        }
    }
    return $links;
};

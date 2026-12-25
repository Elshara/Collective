<?php
namespace Collective;

/**
 * Returns the values of a field among the things found, and how often each occurs. Lists are divided by them, and they
 * are offered as filters.
 *
 *     make('quote', ['text' => 'A', 'by' => 'Ada']); make('quote', ['text' => 'B', 'by' => 'Ada']); make('quote', ['text' => 'C', 'by' => 'Ben']);
 *     Find::kind('quote')->groups('by')  →  ['Ada' => 2, 'Ben' => 1]
 *     Find::kind('quote')->groups('kind')  →  ['quote' => 3]
 */
return function (Find $find, string $field, int $most = 100): array {
    [$joins, $where, $values] = $find->sql();
    $source = Find::source($field);
    if ($source['column']) { $sql = "SELECT {$source['column']} AS v, COUNT(*) AS n FROM {thing} t $joins WHERE $where GROUP BY {$source['column']} ORDER BY n DESC, v LIMIT $most"; }
    else { $sql = "SELECT g.text AS v, COUNT(DISTINCT t.id) AS n FROM {thing} t $joins JOIN {thing_value} g ON g.thing = t.id AND g.field = ? WHERE $where GROUP BY g.text ORDER BY n DESC, v LIMIT $most"; array_unshift($values, $field); }
    $groups = [];
    foreach (Db::all($sql, $values) as $row) { $groups[(string) $row['v']] = (int) $row['n']; }
    unset($groups['']);
    return $groups;
};

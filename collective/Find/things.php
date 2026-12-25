<?php
namespace Collective;

/**
 * Returns the things that have been found: number => Thing.
 *
 *     $a = make('quote', ['text' => 'A', 'by' => 'Ada']); $b = make('quote', ['text' => 'B', 'by' => 'Ben']);
 *     array_keys(Find::kind('quote')->things())  →  [$b->id, $a->id]
 *     array_keys(Find::kind('quote', ['where' => [['by', 'is', 'ada']]])->things())  →  [$a->id]
 *     array_keys(Find::kind('quote', ['sort' => 'oldest'])->things(1))  →  [$a->id]
 *     array_keys(Find::kind('quote', ['sort' => 'field:by', 'turn' => true])->things(1, 1))  →  [$a->id]
 */
return function (Find $find, ?int $most = null, int $from = 0): array {
    $most ??= max(1, min(500, (int) ($find->view['size'] ?? 20)));
    [$joins, $where, $values] = $find->sql();
    [$join, $order, $more] = $find->order();
    $rows = Db::all("SELECT t.* FROM {thing} t $joins $join WHERE $where ORDER BY $order LIMIT " . $most . ' OFFSET ' . max(0, $from), array_merge($values, $more));
    $things = [];
    foreach ($rows as $row) { $thing = Thing::from($row); $things[$thing->id] = $thing; }
    return $things;
};

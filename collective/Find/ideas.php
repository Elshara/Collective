<?php
namespace Collective;

/**
 * Returns the ideas that have been found: number => Idea.
 *
 *     $a = make('quote', ['text' => 'A', 'by' => 'Ada']); $b = make('quote', ['text' => 'B', 'by' => 'Ben']);
 *     array_keys(Find::kind('quote')->ideas())  →  [$b->id, $a->id]
 *     array_keys(Find::kind('quote', ['where' => [['by', 'is', 'ada']]])->ideas())  →  [$a->id]
 *     array_keys(Find::kind('quote', ['sort' => 'oldest'])->ideas(1))  →  [$a->id]
 *     array_keys(Find::kind('quote', ['sort' => 'field:by', 'turn' => true])->ideas(1, 1))  →  [$a->id]
 */
return function (Find $find, ?int $most = null, int $from = 0): array {
    $most ??= max(1, min(500, (int) ($find->view['size'] ?? 20)));
    [$joins, $where, $values] = $find->sql();
    [$join, $order, $more] = $find->order();
    $rows = Db::all("SELECT t.* FROM {idea} t $joins $join WHERE $where ORDER BY $order LIMIT " . $most . ' OFFSET ' . max(0, $from), array_merge($values, $more));
    $ideas = [];
    foreach ($rows as $row) { $idea = Idea::from($row); $ideas[$idea->id] = $idea; }
    return $ideas;
};

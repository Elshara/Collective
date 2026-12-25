<?php
namespace Collective;

/**
 * Returns the numbers of all things that have been found, for actions with all of them.
 *
 *     $a = make('quote', ['text' => 'A']); $b = make('quote', ['text' => 'B']);
 *     Find::kind('quote')->ids()  →  [$b->id, $a->id]
 */
return function (Find $find, int $most = 100000): array {
    [$joins, $where, $values] = $find->sql();
    [$join, $order, $more] = $find->order();
    return array_map('intval', Db::column("SELECT t.id FROM {thing} t $joins $join WHERE $where ORDER BY $order LIMIT $most", array_merge($values, $more)));
};

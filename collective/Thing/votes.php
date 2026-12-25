<?php
namespace Collective;

/**
 * Returns how many votes each answer of a poll has: number of the answer => votes.
 *
 *     $poll = make('poll', ['options' => ['Red', 'Blue'], 'many' => true]); Link::add(ben()->id, 'voted', $poll->id, '1,2'); Link::add(cora()->id, 'voted', $poll->id, '2');
 *     $poll->votes()  →  [1 => 1, 2 => 2]
 */
return function (Thing $thing): array {
    $votes = [];
    foreach (array_keys((array) $thing->options) as $n) { $votes[$n + 1] = 0; }
    foreach (Db::all('SELECT value, COUNT(*) AS n FROM {link} WHERE target = ? AND relation = \'voted\' GROUP BY value', [$thing->id]) as $row) {
        foreach (explode(',', $row['value']) as $n) { if (isset($votes[(int) $n])) { $votes[(int) $n] += (int) $row['n']; } }
    }
    return $votes;
};

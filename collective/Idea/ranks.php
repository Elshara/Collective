<?php
namespace Collective;

/**
 * Returns what is in an idea in its own order, and why: number of the idea => [its rank, its kind, whether the idea only
 * points to it]. What somebody has moved by hand has a rank of its own; everything else comes by its date. What is in a
 * space or on the page of a person has no such order, and there is no end to it.
 *
 *     $album = make('album', ['title' => 'A'], ada());
 *     $one = make('photo', ['place' => $album->id, 'position' => 2], ada()); $two = make('photo', ['place' => $album->id, 'position' => 1], ada());
 *     $far = make('photo', [], ben()); Link::add($album->id, 'holds', $far->id, '', 1.5);
 *     $album->ranks() === [$two->id => [1.0, 'photo', false], $far->id => [1.5, 'photo', true], $one->id => [2.0, 'photo', false]]  →  true
 *     $new = make('photo', ['place' => $album->id], ada());
 *     array_key_last($album->ranks()) === $new->id  →  true
 *     make('space')->ranks()  →  []
 */
return function (Idea $idea): array {
    if ($idea instanceof Space || $idea instanceof Person || ! $idea->id) { return []; }
    $rows = Db::all('SELECT t.id, t.kind, COALESCE(p.number, t.created) AS turn, 0 AS far FROM {idea} t LEFT JOIN {idea_value} p ON p.idea = t.id AND p.field = \'position\' AND p.position = 0 WHERE t.place = ? AND t.parent = 0 AND t.state <> \'deleted\''
        . ' UNION ALL SELECT t.id, t.kind, COALESCE(l.number, l.created) AS turn, 1 AS far FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.source = ? AND l.relation = \'holds\' AND t.state <> \'deleted\'', [$idea->id, $idea->id]);
    $ranks = [];
    foreach ($rows as $row) { $ranks[(int) $row['id']] = [(float) $row['turn'], (string) $row['kind'], (bool) (int) $row['far']]; }
    uksort($ranks, static fn ($a, $b) => [$ranks[$a][0], $a] <=> [$ranks[$b][0], $b]);
    return $ranks;
};

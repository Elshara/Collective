<?php
namespace Collective;

/**
 * Returns where somebody can put something: the spaces to which they belong, and the albums, folders, projects and the like
 * that are theirs, that they write together with others, that are open to them in a space, or in which something of theirs
 * is already: number => Idea. Their own come first, and what was used last.
 *
 * With $kinds, only what takes at least one of these kinds. With $isPointedTo, only what can point to them while they stay
 * where they are; a space cannot.
 *
 *     $space = make('space', ['offers' => ['post']], ben()); Link::add(ada()->id, 'member', $space->id);
 *     $album = make('album', [], ada()); $theirs = make('album', ['place' => $space->id], ben()); make('album', [], ben());
 *     array_keys(ada()->shelves()) === [$album->id, $theirs->id, $space->id]  →  true
 *     array_keys(ada()->shelves(['post'])) === [$space->id]  →  true
 *     array_keys(ada()->shelves(['photo'], true)) === [$album->id, $theirs->id]  →  true
 *     Person::guest()->shelves()  →  []
 */
return function (Person $person, array $kinds = [], bool $isPointedTo = false, int $most = 200): array {
    if (! $person->id) { return []; }
    $places = array_keys(array_filter(Kinds::all(), static fn ($one) => ! $isPointedTo && $one->is('space') || ($one->attaches || ! $isPointedTo && $one->holds) && (! $kinds || array_intersect($kinds, Kind::holds($one, $isPointedTo)))));
    if (! $places) { return []; }
    $joined = array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation IN (\'member\', \'writes\') LIMIT 1000', [$person->id]));
    $used = array_map('intval', Db::column('SELECT place FROM {idea} WHERE person = ? AND place > 0 AND parent = 0 GROUP BY place ORDER BY MAX(id) DESC LIMIT 200', [$person->id]));
    $near = array_values(array_unique([...$joined, ...$used]));
    $found = [];
    // Three short questions: a database takes long for one with several ways to be right
    foreach ([['person', [$person->id]], ['id', $near], ['around', $near]] as [$column, $of]) {
        if (! $of) { continue; }
        foreach (Db::all("SELECT * FROM {idea} WHERE $column IN (" . Db::marks($of) . ') AND state = \'public\' AND kind IN (' . Db::marks($places) . ') ORDER BY active DESC, id DESC LIMIT ' . $most, [...$of, ...$places]) as $row) { $found[(int) $row['id']] ??= Idea::from($row); }
    }
    $rank = static fn (Idea $one) => [$one->person === $person->id ? 0 : 1, -$one->active, -$one->id];
    uasort($found, static fn ($a, $b) => $rank($a) <=> $rank($b));
    $shelves = [];
    foreach ($found as $id => $one) {
        if (count($shelves) >= $most) { break; }
        if ((! $kinds || $isPointedTo || array_filter($kinds, static fn ($kind) => $one->takes($kind))) && $person->may('fill', $one)) { $shelves[$id] = $one; }
    }
    return $shelves;
};

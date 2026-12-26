<?php
namespace Collective;

/**
 * Returns how many ideas of each kind somebody finds in an idea, the most frequent kind first: ['photo' => 12, 'album' => 2].
 * It counts what has been put into it and what it points to, as far as the person who looks may see it. Several ideas are
 * counted at once when a list is shown, see warm.php.
 *
 *     $post = make('post'); make('album', ['place' => $post->id]); make('folder', ['place' => $post->id]); make('folder', ['place' => $post->id]); make('folder', ['place' => $post->id, 'state' => 'deleted']);
 *     $post->tally()  →  ['folder' => 2, 'album' => 1]
 *     make('post')->tally()  →  []
 *     $folder = make('folder', [], ada()); make('post', ['place' => $folder->id, 'audience' => 'me'], ada()); Link::add($folder->id, 'holds', make('photo', [], ben())->id);
 *     $folder->tally()  →  ['photo' => 1]
 *     $folder->add(make('comment', ['parent' => make('post', ['place' => $folder->id])->id]));
 *     $folder->tally()  →  ['post' => 1, 'photo' => 1, 'comment' => 1]
 *     Person::current(ada());
 *     $folder->tally()  →  ['post' => 2, 'photo' => 1, 'comment' => 1]
 *     make('folder', ['place' => $folder->id], ada());
 *     [ada()->tally()['folder'], isset(ben()->tally()['folder'])]  →  [1, false]
 */
return function (Idea $idea, array $ids = []): array {
    $person = Person::current();
    $known = Idea::$tallies[$person->id] ?? [];
    $missing = [];
    foreach ($ids ?: [$idea->id] as $id) {
        if (! $id || isset($known[$id])) { continue; }
        if ($id === $idea->id && $idea instanceof Person) { $known[$id] = (new Find($idea->within(), $person))->groups('kind', 50); continue; }
        $known[$id] = [];
        // What is in something that is not public yet is "away" itself, for those who may see it
        $missing[($id === $idea->id ? $idea : Idea::known($id))?->state === 'public' ? 'open' : 'closed'][] = $id;
    }
    // Of what can be ticked off, those that are done are counted as well: under *, for howFar.php
    $ticks = array_filter(array_map(static fn ($kind) => ($field = Kind::tick($kind)) && $field->tick === true ? $field->name : null, Kinds::all()));
    $isDone = $ticks ? 'EXISTS (SELECT 1 FROM {idea_value} v WHERE v.idea = t.id AND v.position = 0 AND (' . implode(' OR ', array_fill(0, count($ticks), 't.kind = ? AND v.field = ?')) . '))' : '1 = 0';
    $names = array_merge(...array_map(null, array_keys($ticks), array_values($ticks)));
    foreach ($missing as $way => $all) {
        [$visible, $values] = (new Find(['states' => $way === 'open' ? ['public'] : ['public', 'away']], $person))->visible();
        foreach (array_chunk($all, 500) as $part) {
            $marks = Db::marks($part);
            $rows = [...Db::all("SELECT t.place AS holder, t.kind, COUNT(*) AS number, SUM(CASE WHEN $isDone THEN 1 ELSE 0 END) AS done FROM {idea} t WHERE t.place IN ($marks) AND t.parent = 0 AND $visible GROUP BY t.place, t.kind", [...$names, ...$part, ...$values]),
                ...Db::all("SELECT l.source AS holder, t.kind, COUNT(*) AS number, SUM(CASE WHEN $isDone THEN 1 ELSE 0 END) AS done FROM {link} l JOIN {idea} t ON t.id = l.target WHERE l.source IN ($marks) AND l.relation = 'holds' AND (t.place <> l.source OR t.parent > 0) AND $visible GROUP BY l.source, t.kind", [...$names, ...$part, ...$values])];
            foreach ($rows as $row) {
                foreach ([$row['kind'] => (int) $row['number'], '*' => (int) $row['done']] as $name => $number) { if ($number) { $known[(int) $row['holder']][$name] = ($known[(int) $row['holder']][$name] ?? 0) + $number; } }
            }
        }
    }
    Idea::$tallies[$person->id] = $known;
    if (empty($known[$idea->id])) { return []; }
    // Kinds that have been switched off are not shown either
    $tally = array_intersect_key($known[$idea->id], array_flip($idea->holds(true)));
    uksort($tally, static fn ($a, $b) => [$tally[$b], Kinds::get($a)->order] <=> [$tally[$a], Kinds::get($b)->order]);
    return $tally;
};

<?php
namespace Collective;

/**
 * Gives a thing another place among the others: before a certain one, or a step earlier or later.
 *
 *     $album = make('album', [], ada()); $a = make('photo', ['title' => 'A', 'place' => $album->id]); $b = make('photo', ['title' => 'B', 'place' => $album->id]); $c = make('photo', ['title' => 'C', 'place' => $album->id]);
 *     $order = static fn () => implode('', array_map(static fn ($thing) => $thing->title, Find::kind('photo', ['place' => $album->id, 'sort' => 'placed'])->things()));
 *     Action::run('arrange', $c, ['before' => $a->id], ada());
 *     $order()  →  'CAB'
 *     Action::run('arrange', $c, ['turn' => 'later'], ada());
 *     $order()  →  'ACB'
 *     Action::run('arrange', $a, ['turn' => 'last'], ada());
 *     $order()  →  'CBA'
 *     $list = make('collection', [], ada()); Link::add($list->id, 'holds', $a->id, '', 1); Link::add($list->id, 'holds', $b->id, '', 2);
 *     $_POST['in'] = (string) $list->id; Action::run('arrange', $b, ['in' => $list->id, 'before' => $a->id], ada());
 *     Db::column('SELECT target FROM {link} WHERE source = ? ORDER BY number', [$list->id]) == [$b->id, $a->id]  →  true
 */
return function (Thing $thing, array $values, Person $person): void {
    $holder = Thing::get((int) (($values['in'] ?? 0) ?: $thing->place));
    if (! $holder || ! $person->may('edit', $holder)) { throw new Problem(t('You cannot change this order.'), '', 403); }
    $isLinked = (bool) $holder->word()->collects_links;
    $places = $isLinked ? Db::pairs('SELECT target, number FROM {link} WHERE source = ? AND relation = \'holds\' ORDER BY number, id', [$holder->id])
        : Db::pairs('SELECT t.id, p.number FROM {thing} t LEFT JOIN {thing_value} p ON p.thing = t.id AND p.field = \'position\' AND p.position = 0 WHERE t.place = ? AND t.parent = 0 AND t.state <> \'deleted\' ORDER BY COALESCE(p.number, 1000000), t.id LIMIT 5000', [$holder->id]);
    $ids = array_map('intval', array_keys($places));
    $at = array_search($thing->id, $ids, true);
    if ($at === false) { throw new Problem(t('It is not in here any more.')); }
    array_splice($ids, $at, 1);
    $before = array_search((int) ($values['before'] ?? 0), $ids, true);
    $to = match ($values['turn'] ?? '') { 'first' => 0, 'earlier' => max(0, $at - 1), 'later' => $at + 1, 'last' => count($ids), default => $before === false ? count($ids) : $before };
    array_splice($ids, $to, 0, [$thing->id]);
    Db::transaction(static function () use ($ids, $places, $isLinked, $holder) {
        foreach ($ids as $n => $id) {
            if ($places[$id] !== null && (int) $places[$id] === $n + 1) { continue; }
            if ($isLinked) { Db::update('link', ['number' => $n + 1], ['source' => $holder->id, 'relation' => 'holds', 'target' => $id]); } elseif ($one = Thing::get($id)) { Thing::keep($one, 'position', $n + 1); }
        }
    });
};

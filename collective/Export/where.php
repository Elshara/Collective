<?php
namespace Collective;

/**
 * Returns which things are taken along, as a condition for the database and its values.
 *
 *     what             mine: what the person has made; saved; network: everything; place:12: a space and all that is in it
 *     ids              these things instead
 *     kinds            only things of these kinds
 *     since, until     only what was published between these moments
 *
 *     make('post', [], ada()); make('note', ['state' => 'draft'], ada()); make('post', [], ben());
 *     [$where, $values] = Export::where(ada(), ['what' => 'mine', 'kinds' => ['post', 'note']]);
 *     (int) Db::value("SELECT COUNT(*) FROM {thing} t WHERE $where", $values)  →  2
 *     Export::where(ada(), ['what' => 'network'])  →  throws
 */
return static function (Person $person, array $choice): array {
    $where = ['t.state <> \'deleted\'']; $values = [];
    $left = Export::LEFT;
    $what = (string) ($choice['what'] ?? 'mine');
    if (isset($choice['ids'])) {
        $ids = array_slice(array_values(array_unique(array_filter(array_map('intval', (array) $choice['ids'])))), 0, 10000) ?: [0];
        $where[] = 't.id IN (' . Db::marks($ids) . ')'; array_push($values, ...$ids);
    } elseif ($what === 'saved') { $where[] = 't.id IN (SELECT target FROM {link} WHERE source = ? AND relation = \'saves\')'; $values[] = $person->id; }
    elseif ($what === 'network') {
        if (! in_array('administrator', $person->rank(), true)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
        $left[] = 'message';
    } elseif (preg_match('/^place:(\d+)$/', $what, $match)) {
        $space = Thing::get((int) $match[1]);
        if (! $space || ! array_intersect(['host', 'moderator', 'author'], $person->roles($space))) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
        $where[] = '(t.id = ? OR t.place = ? OR t.place IN (SELECT id FROM {thing} WHERE place = ?) OR t.root IN (SELECT id FROM {thing} WHERE place = ?))'; array_push($values, $space->id, $space->id, $space->id, $space->id);
    } else { $where[] = 't.person = ?'; $values[] = $person->id; }
    $where[] = 't.kind NOT IN (' . Db::marks($left) . ')'; array_push($values, ...$left);
    if (! empty($choice['kinds'])) { $kinds = array_values((array) $choice['kinds']); $where[] = 't.kind IN (' . Db::marks($kinds) . ')'; array_push($values, ...$kinds); }
    $time = '(CASE WHEN t.published > 0 THEN t.published ELSE t.created END)';
    if (! empty($choice['since'])) { $where[] = "$time >= ?"; $values[] = (int) $choice['since']; }
    if (! empty($choice['until'])) { $where[] = "$time <= ?"; $values[] = (int) $choice['until']; }
    return [implode(' AND ', $where), $values];
};

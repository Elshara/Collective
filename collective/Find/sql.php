<?php
namespace Collective;

/**
 * Translates the view into the language of the database: joins, conditions and values.
 *
 *     [$joins, $where, $values] = Find::kind('photo', ['where' => [['taken', 'after', '2026-01-01']]], Person::guest())->sql();
 *     [str_contains($where, 't.kind = ?'), in_array('photo', $values), str_contains($where, 'v.number > ?')]  →  [true, true, true]
 *     $album = make('album'); $a = make('photo', ['place' => $album->id]); $b = make('photo');
 *     array_keys(Find::kind(['photo', 'album'], ['loose' => true])->things())  →  [$b->id, $album->id]
 */
return function (Find $find): array {
    $view = $find->view;
    $where = $values = [];
    $add = static function (string $sql, array $more = []) use (&$where, &$values): void { $where[] = $sql; array_push($values, ...$more); };
    $kinds = array_values(array_filter((array) ($view['kinds'] ?? []), 'is_string'));
    if (! $kinds) { $kinds = array_keys(isset($view['states']) ? array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'content') : Kind::used()); if (! empty($view['answers'])) { $kinds[] = 'comment'; } }
    count($kinds) === 1 ? $add('t.kind = ?', $kinds) : $add('t.kind IN (' . Db::marks($kinds) . ')', $kinds);
    [$sql, $more] = $find->visible();
    $add($sql, $more);
    if (! empty($view['ids'])) { $ids = array_map('intval', (array) $view['ids']); $add('t.id IN (' . Db::marks($ids) . ')', $ids); }
    if (isset($view['parent'])) { $add('t.parent = ?', [(int) $view['parent']]); }
    elseif (isset($view['root'])) { $add('t.root = ?', [(int) $view['root']]); }
    elseif (empty($view['answers']) && ! array_intersect(['comment', 'message'], $kinds)) { $add('t.parent = 0'); }
    if (! empty($view['person'])) { $people = array_map('intval', (array) $view['person']); $add('t.person IN (' . Db::marks($people) . ')', $people); }
    if (! empty($view['place'])) {
        $place = (int) $view['place'];
        if (empty($view['deep'])) { $add('t.place = ?', [$place]); }
        else { $add('(t.place = ? OR t.place IN (SELECT id FROM {thing} WHERE place = ?))', [$place, $place]); }
    }
    if (! empty($view['loose']) && ($holders = array_keys(array_filter(Kinds::all(), static fn ($kind) => (bool) $kind->holds)))) { $add('(t.place = 0 OR NOT EXISTS (SELECT 1 FROM {thing} h WHERE h.id = t.place AND h.kind IN (' . Db::marks($holders) . ')))', $holders); }
    if (trim((string) ($view['words'] ?? '')) !== '') { [$sql, $more] = Find::words((string) $view['words']); $add($sql, $more); }
    foreach ((array) ($view['where'] ?? []) as $condition) { if ([$sql, $more] = $find->condition((array) $condition)) { $add($sql, $more); } }
    return [! empty($view['words']) ? 'LEFT JOIN {thing_search} s ON s.thing = t.id' : '', implode(' AND ', $where), $values];
};

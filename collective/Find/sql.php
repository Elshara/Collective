<?php
namespace Collective;

/**
 * Translates the view into the language of the database: joins, conditions and values.
 *
 *     [$joins, $where, $values] = Find::kind('photo', ['where' => [['taken', 'after', '2026-01-01']]], Person::guest())->sql();
 *     [str_contains($where, 't.kind = ?'), in_array('photo', $values), str_contains($where, 'v.number > ?')]  →  [true, true, true]
 *     $album = make('album'); $a = make('photo', ['place' => $album->id]); $b = make('photo'); $inner = make('album', ['place' => $album->id]); $c = make('photo', ['place' => $inner->id]);
 *     array_keys(Find::kind(['photo', 'album'], ['loose' => true])->ideas())  →  [$b->id, $album->id]
 *     Find::kind('photo', ['place' => $album->id])->ids()  →  [$a->id]
 *     Find::kind('photo', ['place' => $album->id, 'deep' => true])->ids()  →  [$c->id, $a->id]
 *     $project = make('project'); $news = make('post', ['place' => $project->id]);
 *     Find::kind(['post', 'project'], ['loose' => true])->ids()  →  [$news->id, $project->id]
 *     $list = make('collection'); Link::add($list->id, 'holds', $c->id, '', 1); $own = make('photo', ['place' => $list->id]);
 *     Find::kind('photo', ['in' => $list->id, 'sort' => 'placed'])->ids()  →  [$c->id, $own->id]
 *     $answer = make('comment', ['parent' => $own->id]); $other = make('comment', ['parent' => $own->id]); $list->add($answer);
 *     Find::kind(['photo', 'comment'], ['in' => $list->id, 'sort' => 'placed'])->ids()  →  [$c->id, $own->id, $answer->id]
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
    if (! empty($view['ids'])) { $add('t.id IN (' . implode(',', array_map('intval', (array) $view['ids'])) . ')'); }
    if (! empty($view['in'])) {
        // These numbers are asked for first: databases take long for a question inside another one that has an "or" in front of it
        $far = array_map('intval', Db::column('SELECT target FROM {link} WHERE source = ? AND relation = \'holds\' LIMIT 20000', [(int) $view['in']]));
        // An answer is where the idea is that it answers: it does not count, unless somebody has put it there
        $add($far ? '(t.place = ? AND t.parent = 0 OR t.id IN (' . implode(',', $far) . '))' : 't.place = ? AND t.parent = 0', [(int) $view['in']]);
    }
    if (isset($view['parent'])) { $add('t.parent = ?', [(int) $view['parent']]); }
    elseif (isset($view['root'])) { $add('t.root = ?', [(int) $view['root']]); }
    elseif (empty($view['answers']) && empty($view['in']) && ! array_intersect(['comment', 'message'], $kinds)) { $add('t.parent = 0'); }
    if (! empty($view['person'])) { $people = array_map('intval', (array) $view['person']); $add('t.person IN (' . Db::marks($people) . ')', $people); }
    if (! empty($view['place'])) {
        $place = (int) $view['place'];
        if (empty($view['deep'])) { $add('t.place = ?', [$place]); }
        elseif (($holder = Idea::get($place)) instanceof Space) { in_array('space', $kinds, true) ? $add('(t.around = ? AND t.id <> ? OR t.place = ?)', [$place, $place, $place]) : $add('t.around = ?', [$place]); }
        else { $holders = [$place, ...($holder ? $holder->holders() : [])]; $add('t.place IN (' . Db::marks($holders) . ')', $holders); }
    }
    // The page of a person: what this person has made, and what others have put there
    $wall = (int) ($view['wall'] ?? 0);
    if ($wall) { $add('(t.person = ? OR t.place = ?)', [$wall, $wall]); }
    // What stands on its own: not the photos in an album, nor the album that is attached to a post
    if (! empty($view['loose'])) {
        $parts = array_keys(array_filter(Kinds::all(), static fn ($kind) => $kind->isPart || $kind->attaches || $kind->places)) ?: [''];
        $add('(t.place = 0 OR t.place = t.around OR t.kind NOT IN (' . Db::marks($parts) . ')' . ($wall ? ' OR t.place = ?' : '') . ')', $wall ? [...$parts, $wall] : $parts);
    }
    if (trim((string) ($view['words'] ?? '')) !== '') { [$sql, $more] = Find::words((string) $view['words']); $add($sql, $more); }
    foreach ((array) ($view['where'] ?? []) as $condition) { if ([$sql, $more] = $find->condition((array) $condition)) { $add($sql, $more); } }
    return [! empty($view['words']) ? 'LEFT JOIN {idea_search} s ON s.idea = t.id' : '', implode(' AND ', $where), $values];
};

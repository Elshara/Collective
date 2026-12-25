<?php
namespace Collective;

/**
 * Suggests spaces that somebody has not joined: those of the people one follows, those with the same interests, and
 * popular ones. Returns id => reason.
 *
 *     $space = make('space', ['title' => 'Gardeners', 'tags' => ['roses']], ben()); ada()->tags = ['roses']; ada()->save();
 *     Suggest::spaces(ada())  →  [$space->id => 'About roses']
 *     $space->admit(ada());
 *     Suggest::spaces(ada())  →  []
 */
return function (Person $person, int $most = 6): array {
    $points = $reasons = [];
    $add = static function (int $id, float $n, string $reason) use (&$points, &$reasons): void { $points[$id] = ($points[$id] ?? 0) + $n; $reasons[$id] ??= $reason; };
    foreach ((array) $person->tags as $tag) { foreach (Db::column('SELECT v.thing FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'tags\' AND v.text = ? AND t.kind = \'space\' LIMIT 40', [$tag]) as $id) { $add((int) $id, 3, t('About {tag}', ['tag' => $tag])); } }
    foreach (Db::all('SELECT l.target AS id, COUNT(*) AS n, MIN(m.target) AS by_whom FROM {link} m JOIN {link} l ON l.source = m.target AND l.relation = \'member\' WHERE m.source = ? AND m.relation = \'follows\' GROUP BY l.target ORDER BY n DESC LIMIT 40', [$person->id]) as $row) { $add((int) $row['id'], 2 * $row['n'], t('{name} is there', ['name' => Thing::get((int) $row['by_whom'])?->title ?? t('Somebody')])); }
    if (count($points) < $most) { foreach (Find::kind('space', ['sort' => 'popular'], $person)->ids(3 * $most) as $n => $id) { $add($id, 1 / (2 + $n), ''); } }
    $known = array_flip(array_merge(Link::targets($person->id, 'member'), Link::targets($person->id, 'unwanted')));
    arsort($points);
    $found = [];
    foreach (array_diff_key($points, $known) as $id => $n) {
        $space = Thing::get($id);
        if ($space instanceof Space && $space->state === 'public' && $space->person !== $person->id && $person->sees($space)) { $found[$id] = $reasons[$id]; }
        if (count($found) >= $most) { break; }
    }
    return $found;
};

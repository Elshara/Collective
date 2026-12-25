<?php
namespace Collective;

/**
 * Suggests people whom somebody does not follow yet: those followed by the people one follows, those with the same
 * interests or from the same place, those in the same spaces; then those whom many follow. Returns id => reason.
 *
 *     $dora = person_called('dora'); $emil = person_called('emil', ['tags' => ['roses']]); ada()->tags = ['roses']; ada()->save();
 *     Link::add(ada()->id, 'follows', ben()->id); Link::add(ben()->id, 'follows', $dora->id);
 *     $found = Suggest::people(ada());
 *     [$found[$dora->id], $found[$emil->id]]  →  ['Followed by Ben', 'Also likes roses']
 *     isset($found[ben()->id])  →  false
 *     Link::add(ada()->id, 'unwanted', $dora->id);
 *     isset(Suggest::people(ada())[$dora->id])  →  false
 */
return function (Person $person, int $most = 12): array {
    $points = $reasons = [];
    $add = static function (int $id, float $n, string $reason) use (&$points, &$reasons): void { $points[$id] = ($points[$id] ?? 0) + $n; $reasons[$id] ??= $reason; };
    foreach (Db::all('SELECT l.target AS id, COUNT(*) AS n, MIN(m.target) AS by_whom FROM {link} m JOIN {link} l ON l.source = m.target AND l.relation = \'follows\' WHERE m.source = ? AND m.relation = \'follows\' GROUP BY l.target ORDER BY n DESC LIMIT 60', [$person->id]) as $row) {
        $n = (int) $row['n'];
        $name = Thing::get((int) $row['by_whom'])?->title ?? t('Somebody');
        $add((int) $row['id'], 3 * $n, $n === 1 ? t('Followed by {name}', ['name' => $name]) : t('Followed by {name} and {n} others you follow', ['name' => $name, 'n' => $n - 1]));
    }
    foreach (Db::all('SELECT l.source AS id, COUNT(*) AS n, MIN(m.target) AS place FROM {link} m JOIN {link} l ON l.target = m.target AND l.relation = \'member\' WHERE m.source = ? AND m.relation = \'member\' GROUP BY l.source ORDER BY n DESC LIMIT 60', [$person->id]) as $row) { $add((int) $row['id'], 1.5 * $row['n'], t('Also in {space}', ['space' => Thing::get((int) $row['place'])?->title ?? ''])); }
    foreach ((array) $person->tags as $tag) { foreach (Db::column('SELECT v.thing FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'tags\' AND v.text = ? AND t.kind = \'person\' LIMIT 60', [$tag]) as $id) { $add((int) $id, 2, t('Also likes {tag}', ['tag' => $tag])); } }
    foreach (Db::column('SELECT l.source FROM {link} l WHERE l.target = ? AND l.relation = \'follows\' ORDER BY l.created DESC LIMIT 60', [$person->id]) as $id) { $add((int) $id, 4, t('Follows you')); }
    if (count($points) < $most) { foreach (Find::kind('person', ['sort' => 'popular'], $person)->ids(3 * $most) as $n => $id) { $add($id, 1 / (2 + $n), ''); } }
    $known = array_flip(array_merge([$person->id], Link::targets($person->id, 'follows'), Link::targets($person->id, 'unwanted'), Link::targets($person->id, 'blocks'), Link::targets($person->id, 'mutes')));
    arsort($points);
    $found = [];
    foreach (array_diff_key($points, $known) as $id => $n) {
        $one = Thing::get($id);
        if ($one instanceof Person && $one->state === 'public' && $person->sees($one)) { $found[$id] = $reasons[$id]; }
        if (count($found) >= $most) { break; }
    }
    return $found;
};

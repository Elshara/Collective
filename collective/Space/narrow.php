<?php
namespace Collective;

/**
 * Sees to it that nothing in a space is shown to more people than the space allows, however deep it is. Returns how many
 * ideas that concerned.
 *
 *     $space = make('space', ['title' => 'Quiet', 'contents' => 'insiders'], ada()); $album = make('album', ['place' => $space->id, 'audience' => 'place'], ada());
 *     $photo = make('photo', ['place' => $album->id], ada()); Db::update('idea', ['audience' => 'members', 'gate' => 0], ['id' => $photo->id]);
 *     [Space::narrow($space), Db::value('SELECT audience FROM {idea} WHERE id = ?', [$photo->id])]  →  [1, 'place']
 *
 * A space in another one becomes narrower together with it, and so does everything in it.
 *
 *     $outer = make('space', ['title' => 'Outer'], ada()); $inner = make('space', ['title' => 'Inner', 'place' => $outer->id], ada());
 *     $album = make('album', ['place' => $inner->id, 'audience' => 'place'], ada()); $photo = make('photo', ['place' => $album->id, 'audience' => 'members'], ada());
 *     $outer->contents = 'insiders'; $outer->save();
 *     [Idea::get($inner->id)->audience, Idea::get($photo->id)->audience, Db::value('SELECT audience FROM {idea} WHERE id = ?', [$photo->id])]  →  ['place', 'place', 'place']
 */
return function (Space $space): int {
    $limit = $space->limit();
    if ($limit === 'everyone') { return 0; }
    $wide = $limit === 'place' ? ['everyone', 'members', 'followers', 'friends'] : ['everyone'];
    $ids = array_map('intval', Db::column('SELECT id FROM {idea} WHERE around = ? AND gate = 0 AND kind <> ? AND audience IN (' . Db::marks($wide) . ')', [$space->id, $space->kind, ...$wide]));
    if (Step::$open) { foreach (Idea::many(array_slice($ids, 0, Step::MOST + 1)) as $one) { Step::changes($one); } } // what they have chosen comes back as well
    $count = 0;
    foreach (array_chunk($ids, 500) as $part) {
        $marks = Db::marks($part);
        array_push($part, ...$part);
        $all = Db::column("SELECT id FROM {idea} WHERE id IN ($marks) OR gate IN ($marks)", $part);
        Db::exec("UPDATE {idea} SET audience = ? WHERE id IN ($marks) OR gate IN ($marks)", [$limit, ...$part]);
        foreach ($all as $id) { if ($known = Idea::known((int) $id)) { $gate = $known->gate; $known->audience = $limit; $known->gate = $gate; } }
        $count += count($all);
        Tag::recount(array_map('intval', $all));
    }
    return $count;
};

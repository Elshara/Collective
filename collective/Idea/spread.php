<?php
namespace Collective;

/**
 * Passes on to everything that is in an idea, or that was said about it, what depends on it: who may see it, in which space
 * it is, and whether it can be seen at all. It is called whenever an idea is saved with such a change. Returns how many
 * ideas have changed.
 *
 *     $post = make('post', ['title' => 'Our trip'], ada()); $album = make('album', ['place' => $post->id], ada()); $photo = make('photo', ['place' => $album->id], ada());
 *     $comment = make('comment', ['parent' => $photo->id], ben());
 *     $post->audience = 'friends'; $post->save();
 *     [$album->audience, $photo->audience, $comment->audience]  →  ['friends', 'friends', 'friends']
 *     $post->state = 'deleted'; $post->save();
 *     [$album->state, $photo->state, $comment->state, ben()->sees($photo)]  →  ['away', 'away', 'away', false]
 *     $album->state = 'deleted'; $album->save(); $post->state = 'public'; $post->save();
 *     [$album->state, $photo->state]  →  ['deleted', 'away']
 *     $album->state = 'public'; $album->save();
 *     [$photo->state, $comment->state]  →  ['public', 'public']
 *     $space = make('space', ['title' => 'Roses'], ada()); $post = make('post', ['place' => $space->id, 'audience' => 'me'], ben()); $album = make('album', ['place' => $post->id, 'audience' => 'members'], ben()); $photo = make('photo', ['place' => $album->id], ben());
 *     $space->contents = 'insiders'; $space->save();
 *     [$post->audience, $album->audience, $photo->audience, cora()->sees($photo), Person::guest()->sees($photo)]  →  ['me', 'place', 'place', true, false]
 */
return function (Idea $idea): int {
    $columns = 'id, kind, person, place, parent, root, around, gate, circle, audience, state';
    $level = [$idea->id => $idea->row()];
    $count = 0;
    // A space that shows less than before: that concerns everything for which somebody has chosen more, however deep it is
    if ($idea instanceof Space && ($limit = $idea->limit()) !== 'everyone') {
        $wide = $limit === 'place' ? ['everyone', 'members', 'followers', 'friends'] : ['everyone'];
        $ids = array_map('intval', Db::column('SELECT id FROM {idea} WHERE around = ? AND gate = 0 AND kind <> ? AND audience IN (' . Db::marks($wide) . ')', [$idea->id, $idea->kind, ...$wide]));
        if (Step::$open) { foreach (Idea::many(array_slice($ids, 0, Step::MOST + 1)) as $one) { Step::changes($one); } } // what they have chosen comes back as well
        foreach (array_chunk($ids, 500) as $part) {
            $marks = Db::marks($part);
            array_push($part, ...$part);
            $all = Db::column("SELECT id FROM {idea} WHERE id IN ($marks) OR gate IN ($marks)", $part);
            Db::exec("UPDATE {idea} SET audience = ? WHERE id IN ($marks) OR gate IN ($marks)", [$limit, ...$part]);
            foreach ($all as $id) { if ($known = Idea::known((int) $id)) { $gate = $known->gate; $known->audience = $limit; $known->gate = $gate; } }
            $count += count($all);
        }
    }
    for ($depth = 0; $level && $depth < 50; $depth++) {
        $next = $alike = [];
        foreach (array_chunk(array_keys($level), 300) as $ids) {
            $marks = Db::marks($ids);
            $rows = array_merge(Db::all("SELECT $columns FROM {idea} WHERE place IN ($marks) AND parent = 0", $ids), Db::all("SELECT $columns FROM {idea} WHERE root IN ($marks) AND parent <> 0", $ids));
            foreach ($rows as $row) {
                $above = $level[(int) $row['parent'] ? (int) $row['root'] : (int) $row['place']] ?? null;
                if (! $above || (int) $row['id'] === $idea->id) { continue; }
                $new = Idea::inherit($row, $above) + ((int) $row['parent'] ? ['place' => (int) $above['place']] : []);
                $changed = array_filter($new, static fn ($value, $name) => (string) $value !== (string) $row[$name], ARRAY_FILTER_USE_BOTH);
                // Only below what has changed can anything else change
                if (! $changed) { continue; }
                $alike[json_encode($changed)][] = (int) $row['id'];
                $next[(int) $row['id']] = $new + $row;
            }
        }
        foreach ($alike as $changed => $ids) {
            $changed = json_decode($changed, true);
            foreach (array_chunk($ids, 500) as $part) { Db::exec('UPDATE {idea} SET ' . implode(', ', array_map(static fn ($name) => "$name = ?", array_keys($changed))) . ' WHERE id IN (' . Db::marks($part) . ')', [...array_values($changed), ...$part]); }
            foreach ($ids as $id) { if ($known = Idea::known($id)) { foreach (array_intersect_key($next[$id], ['place' => 0, 'around' => 0, 'circle' => 0, 'audience' => 0, 'gate' => 0, 'state' => 0]) as $name => $value) { $known->$name = $value; } } }
        }
        $count += count($next);
        $level = $next;
    }
    if ($count) { Person::forgetRoles(); }
    return $count;
};

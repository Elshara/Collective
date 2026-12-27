<?php
namespace Collective;

/**
 * Takes back what people have been told, as long as they have not seen it: about an idea that is gone, or, with $types, about
 * something that somebody does not do any more. If others have done the same, only this one person is left out.
 *
 *     $post = make('post', ['title' => 'Roses'], ada()); Action::run('like', $post, [], ben()); Action::run('like', $post, [], cora());
 *     Notice::withdraw($post, cora(), ['like']);
 *     Notice::text(Notice::of(ada())[0])  →  'Ben likes “Roses”'
 *     Action::run('like', $post, ['state' => 'off'], ben());
 *     Notice::of(ada())  →  []
 *
 * Whoever answers twice by mistake and deletes one of the two has still answered.
 *
 *     $first = Action::run('reply', $post, ['text' => 'x'], ben())->made; $second = Action::run('reply', $post, ['text' => 'x'], ben())->made;
 *     Action::run('delete', $second, [], ben());
 *     Notice::url(Notice::of(ada())[0]) === $first->url()  →  true
 *     Action::run('delete', $first, [], ben());
 *     Notice::count(ada())  →  0
 */
return function (Idea $idea, ?Person $actor = null, array $types = []): int {
    $about = array_values(array_unique(array_filter([$idea->id, ...($types ? [] : [$idea->parent, $idea->root, (int) $idea->shared])])));
    $count = 0;
    foreach (Db::all('SELECT * FROM {notice} WHERE idea IN (' . Db::marks($about) . ') AND seen = 0' . ($types ? ' AND type IN (' . Db::marks($types) . ')' : ''), [...$about, ...$types]) as $row) {
        $data = (array) json_decode((string) $row['data'], true);
        // Its author hears what has become of it
        if (! $types && ((int) ($data['at'] ?? $row['idea']) !== $idea->id || (int) $row['person'] === $idea->person)) { continue; }
        $who = $actor?->id ?? (int) $row['actor'];
        $people = array_map('intval', (array) ($data['people'] ?? [$row['actor']]));
        if (! in_array($who, $people, true)) { continue; }
        $left = array_values(array_diff($people, [$who]));
        $other = ! $types && $idea->parent ? (int) Db::value('SELECT MAX(id) FROM {idea} WHERE root = ? AND person = ? AND state = \'public\' AND id <> ? AND published > ?', [$idea->root, $who, $idea->id, time() - 7 * 86400]) : 0;
        if ($other) { Db::update('notice', ['data' => json_encode(['at' => $other] + $data)], ['id' => $row['id']]); }
        elseif ($left) { Db::update('notice', ['actor' => $left[0], 'others' => max(0, (int) $row['others'] - 1), 'data' => json_encode(['people' => $left] + array_diff_key($data, ['at' => 0]))], ['id' => $row['id']]); }
        else { Db::exec('DELETE FROM {notice} WHERE id = ?', [$row['id']]); }
        $count++;
        if (($to = Idea::get((int) $row['person'])) instanceof Person) { Pulse::beat($to); }
    }
    return $count;
};

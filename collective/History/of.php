<?php
namespace Collective;

/**
 * Returns what has been done, the latest first. $where can contain thing, person, place, action, since and via.
 *
 *     $post = make('post', ['title' => 'A'], ada());
 *     Action::run('edit', $post, ['title' => 'B'], ada());
 *     $entry = History::of(['thing' => $post->id])[0];
 *     [$entry['action'], $entry['was'], $entry['became']]  →  ['edit', ['title' => 'A'], ['title' => 'B']]
 *     History::of(['thing' => $post->id, 'action' => 'delete'])  →  []
 */
return function (array $where = [], int $most = 50, int $from = 0): array {
    $sql = ['1 = 1'];
    $values = [];
    foreach (['thing', 'person', 'place', 'action', 'via'] as $name) { if (isset($where[$name]) && $where[$name] !== '') { $sql[] = "$name = ?"; $values[] = $where[$name]; } }
    if (! empty($where['since'])) { $sql[] = 'happened >= ?'; $values[] = (int) $where['since']; }
    if (! empty($where['changes'])) { $sql[] = 'was IS NOT NULL'; }
    $rows = Db::all('SELECT * FROM {history} WHERE ' . implode(' AND ', $sql) . ' ORDER BY id DESC LIMIT ' . max(1, $most) . ' OFFSET ' . max(0, $from), $values);
    foreach ($rows as $i => $row) {
        foreach (['id', 'person', 'thing', 'place', 'happened', 'undone'] as $name) { $rows[$i][$name] = (int) $row[$name]; }
        foreach (['was', 'became'] as $name) { $rows[$i][$name] = $row[$name] === null ? null : (array) json_decode($row[$name], true); }
    }
    return $rows;
};

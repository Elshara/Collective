<?php
namespace Collective;

/**
 * Returns what has been done, the latest first. $where can contain id, idea, person, place, action, since and via. "for" names
 * whoever wants to know: what others have done only for themselves is left out then; see History/seen.php for the details.
 * With "changes", only what has become different is told, and not what is new.
 *
 *     $post = make('post', ['title' => 'A'], ada());
 *     Action::run('edit', $post, ['title' => 'B'], ada());
 *     $entry = History::of(['idea' => $post->id])[0];
 *     [$entry['action'], $entry['was'], $entry['became']]  →  ['edit', ['title' => 'A'], ['title' => 'B']]
 *     History::of(['idea' => $post->id, 'action' => 'delete'])  →  []
 *     Action::run('save', $post, [], ben());
 *     [count(History::of(['idea' => $post->id, 'for' => ben()])), count(History::of(['idea' => $post->id, 'for' => cora()]))]  →  [2, 1]
 */
return function (array $where = [], int $most = 50, int $from = 0): array {
    $sql = ['1 = 1'];
    $values = [];
    foreach (['id', 'idea', 'person', 'place', 'action', 'via'] as $name) { if (isset($where[$name]) && $where[$name] !== '') { $sql[] = "$name = ?"; $values[] = $where[$name]; } }
    if (! empty($where['since'])) { $sql[] = 'happened >= ?'; $values[] = (int) $where['since']; }
    if (isset($where['for'])) {
        $private = array_keys(array_filter(Actions::all(), static fn ($action) => Action::isPrivate($action)));
        $sql[] = '(person = ? OR action NOT IN (' . Db::marks($private) . '))';
        array_push($values, $where['for']->id, ...$private);
    }
    // Something new has not changed anything, see Step/record.php
    if (! empty($where['changes'])) { $sql[] = 'was IS NOT NULL AND was NOT LIKE \'{"_made"%\''; }
    $rows = Db::all('SELECT * FROM {history} WHERE ' . implode(' AND ', $sql) . ' ORDER BY id DESC LIMIT ' . max(1, $most) . ' OFFSET ' . max(0, $from), $values);
    foreach ($rows as $i => $row) {
        foreach (['id', 'person', 'idea', 'place', 'happened', 'undone'] as $name) { $rows[$i][$name] = (int) $row[$name]; }
        foreach (['was', 'became'] as $name) { $rows[$i][$name] = $row[$name] === null ? null : (array) json_decode($row[$name], true); }
    }
    return $rows;
};

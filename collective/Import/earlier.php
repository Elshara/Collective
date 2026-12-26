<?php
namespace Collective;

/**
 * Finds the thing that has been made of something from the old place, now or in an earlier import. $ids: numbers there, or
 * addresses. What somebody else has imported does not count, unless an administrator imports for all.
 *
 *     $import = Thing::make('import', ['format' => 'rss', 'site' => 'old.example'], ada());
 *     $post = make('post', ['was' => [$import->key('5'), 'old.example/roses']], ada());
 *     [$import->earlier('5')->id === $post->id, $import->earlier('https://old.example/roses/')->id === $post->id, $import->earlier('6')]  →  [true, true, null]
 *     Thing::make('import', ['format' => 'rss', 'site' => 'old.example'], ben())->earlier('5')  →  null
 */
return function (Import $import, string ...$ids): ?Thing {
    $words = [];
    foreach ($ids as $id) { if ($id !== '') { $words[] = $import->key($id); if (preg_match('~^(https?:/)?/~i', $id)) { $words[] = Import::was($id); } } }
    if (! $words) { return null; }
    $isForAll = in_array('administrator', $import->author()->rank(), true);
    $id = Db::value('SELECT v.thing FROM {thing_value} v JOIN {thing} t ON t.id = v.thing WHERE v.field = \'was\' AND v.text IN (' . Db::marks($words) . ')' . ($isForAll ? '' : ' AND t.person = ?')
        . ' ORDER BY CASE WHEN t.state = \'deleted\' THEN 1 ELSE 0 END, t.id DESC LIMIT 1', $isForAll ? $words : [...$words, $import->person]);
    return $id ? Thing::get((int) $id) : null;
};

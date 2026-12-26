<?php
namespace Collective;

/**
 * Returns how many things of each kind are in a thing: ['photo' => 12, 'folder' => 2]. Several things are counted at once
 * when a list is shown, see warm.php.
 *
 *     $post = make('post'); make('album', ['place' => $post->id]); make('folder', ['place' => $post->id]); make('folder', ['place' => $post->id, 'state' => 'deleted']);
 *     $post->tally()  →  ['album' => 1, 'folder' => 1]
 *     make('post')->tally()  →  []
 */
return function (Thing $thing, array $ids = []): array {
    $missing = array_values(array_filter($ids ?: [$thing->id], static fn ($id) => ! isset(Thing::$tallies[$id])));
    foreach (array_chunk($missing, 500) as $part) {
        foreach ($part as $id) { Thing::$tallies[$id] = []; }
        foreach (Db::all('SELECT place, kind, COUNT(*) AS number FROM {thing} WHERE place IN (' . Db::marks($part) . ') AND parent = 0 AND state = \'public\' GROUP BY place, kind ORDER BY kind', $part) as $row) { Thing::$tallies[(int) $row['place']][$row['kind']] = (int) $row['number']; }
    }
    return Thing::$tallies[$thing->id] ?? [];
};

<?php
namespace Collective;

/**
 * Returns how many ideas of each kind are in an idea: ['photo' => 12, 'folder' => 2]. Several ideas are counted at once
 * when a list is shown, see warm.php.
 *
 *     $post = make('post'); make('album', ['place' => $post->id]); make('folder', ['place' => $post->id]); make('folder', ['place' => $post->id, 'state' => 'deleted']);
 *     $post->tally()  →  ['album' => 1, 'folder' => 1]
 *     make('post')->tally()  →  []
 */
return function (Idea $idea, array $ids = []): array {
    $missing = array_values(array_filter($ids ?: [$idea->id], static fn ($id) => ! isset(Idea::$tallies[$id])));
    foreach (array_chunk($missing, 500) as $part) {
        foreach ($part as $id) { Idea::$tallies[$id] = []; }
        foreach (Db::all('SELECT place, kind, COUNT(*) AS number FROM {idea} WHERE place IN (' . Db::marks($part) . ') AND parent = 0 AND state = \'public\' GROUP BY place, kind ORDER BY kind', $part) as $row) { Idea::$tallies[(int) $row['place']][$row['kind']] = (int) $row['number']; }
    }
    return Idea::$tallies[$idea->id] ?? [];
};

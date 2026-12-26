<?php
namespace Collective;

/**
 * Puts together what belongs together, once everything is there: comments and what they are about, albums and their photos.
 * Some archives have answers in front of what they answer, so it goes through them until nothing changes any more.
 *
 *     $lines = ['{"id":"3","kind":"comment","about":"2","text":"C"}', '{"id":"2","kind":"comment","about":"1","text":"B"}', '{"id":"1","kind":"post","text":"A"}', '{"id":"9","kind":"comment","about":"8","text":"D"}'];
 *     $import = make('import', ['format' => 'json', 'total' => 4, 'options' => ['kinds' => ['post' => 'post', 'comment' => 'comment']]]);
 *     file_put_contents($import->folder() . '/records', implode("\n", $lines) . "\n");
 *     $import->build(microtime(true) + 5);
 *     $import->at = 0;
 *     [$import->join(microtime(true) + 5), $import->counts]  →  [true, ['waits' => 0, 'made' => 3, 'left' => 1]]
 *     $import->earlier('3')->parent === $import->earlier('2')->id  →  true
 */
return function (Import $import, float $end): bool {
    $waits = (int) ($import->counts['waits'] ?? 0);
    $hasAlbums = (bool) array_intersect(array_keys((array) $import->found), ['album', 'collection', 'course']);
    if (! $waits && ! $hasAlbums) { return true; }
    while (true) {
        foreach ($import->records((int) $import->at) as $at => $record) {
            if (! empty($record['holds']) && ! $import->round) {
                $holder = $import->earlier((string) $record['id']);
                foreach ($holder ? array_values((array) $record['holds']) : [] as $n => $id) {
                    $thing = $import->earlier((string) $id);
                    if (! $thing || $thing->came !== $import->id) { continue; }
                    if ($holder->word()->collects_links) { Link::add($holder->id, 'holds', $thing->id, '', $n + 1); }
                    elseif (in_array($thing->kind, (array) $holder->word()->holds, true) && $thing->place !== $holder->id) { $thing->place = $holder->id; $thing->position = $n + 1; $thing->save(); }
                }
                if ($holder) { $import->touched[$holder->id] = true; }
            }
            if ($record['kind'] === 'comment' && ($import->counts['waits'] ?? 0) > 0 && ! $import->earlier((string) $record['id'])) {
                $what = $import->take($record);
                if ($what !== 'waits') { $import->count('waits', -1); $import->count($what); $import->joined = (int) $import->joined + 1; }
            }
            $import->at = $at;
            if (microtime(true) > $end) { return false; }
        }
        $import->at = 0;
        $import->round = (int) $import->round + 1;
        if (! $import->joined || ! ($import->counts['waits'] ?? 0)) { break; }
        $import->joined = 0;
    }
    // What is left answers something that is not in the archive
    if ($waits = (int) ($import->counts['waits'] ?? 0)) { $import->count('waits', -$waits); $import->count('left', $waits); }
    return true;
};

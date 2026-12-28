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
 *     $lines = ['{"id":"1","kind":"post","text":"A"}', '{"id":"2","kind":"comment","about":"1","root":"1","text":"B","person":{"title":"Ben"}}', '{"id":"3","kind":"comment","about":"2","root":"1","text":"C"}'];
 *     $other = make('import', ['format' => 'rss', 'site' => 'old.example', 'total' => 3, 'options' => ['kinds' => ['post' => 'post', 'comment' => 'comment']]]);
 *     file_put_contents($other->folder() . '/records', implode("\n", $lines) . "\n");
 *     $other->build(microtime(true) + 5);
 *     $other->at = 0;
 *     [$other->join(microtime(true) + 5), $other->counts, $other->earlier('3')->parent === $other->earlier('1')->id]  →  [true, ['made' => 2, 'left' => 1, 'waits' => 0], true]
 */
return function (Import $import, float $end): bool {
    $waits = (int) ($import->counts['waits'] ?? 0);
    $hasAlbums = (bool) array_filter(array_keys((array) $import->found), static fn ($name) => (bool) Kinds::find((string) $name)?->holds);
    $isCopy = $import->format === 'json';
    // Fields that point to other ideas, by kind
    $pointers = [];
    foreach (array_keys((array) $import->found) as $name) { if (Kinds::exists((string) $name)) { $pointers[$name] = array_filter(Field::asked((string) $name), static fn ($field) => $field->type()->is('idea') || $field->points); } }
    $isLast = (bool) $import->isLast;
    if (! $waits && ! $hasAlbums && ! $isCopy && ! array_filter($pointers)) { return true; }
    while (true) {
        foreach ($import->records((int) $import->at) as $at => $record) {
            if (! empty($record['holds']) && ! $import->round) {
                $holder = $import->earlier((string) $record['id']);
                $order = [];
                foreach ($holder ? array_values((array) $record['holds']) : [] as $n => $id) {
                    $idea = $import->earlier((string) $id);
                    if (! $idea || $idea->came !== $import->id) { continue; }
                    $order[] = $idea->id;
                    if ($idea->place === $holder->id) { continue; }
                    // It can be in one place only. Others point to it, such as a second album with the same photo
                    $isElsewhere = $idea->place && ! ($at = Idea::get($idea->place)) instanceof Space && ! $at instanceof Person;
                    if ($isElsewhere || $holder->word()->refers && ! in_array($idea->kind, (array) $holder->word()->holds, true) || in_array($id, (array) ($record['refers'] ?? []), true)) { if (in_array($idea->kind, $holder->holds(true), true)) { Link::add($holder->id, 'holds', $idea->id, '', $n + 1); } }
                    elseif ($holder->takes($idea->kind)) { $idea->place = $holder->id; $idea->position = $n + 1; if ($idea->audience === $holder->audience) { $idea->audience = ''; } $idea->save(); }
                }
                if ($holder) { $import->touched[$holder->id] = true; if ($order && array_values(array_intersect($holder->held(), $order)) !== $order) { $holder->order($order); } }
            }
            // What points to something that came later can find it now
            if (! $import->round && ($isCopy && (isset($record['more']['solution']) || isset($record['more']['fills']) || isset($record['shared'])) || ! empty($record['inside']) || array_intersect_key((array) $record['values'], $pointers[$record['kind']] ?? []))) { $import->settle($record); }
            if ($record['kind'] === 'comment' && ($import->counts['waits'] ?? 0) > 0 && ! $import->earlier((string) $record['id'])) {
                $what = $import->take($record + ['isLast' => $isLast]);
                // Those that are left out have been counted before, or are counted at the end
                if (! in_array($what, ['waits', 'left'], true)) { $import->count('waits', -1); $import->count($what); $import->joined = (int) $import->joined + 1; }
            }
            $import->at = $at;
            if (microtime(true) > $end) { return false; }
        }
        $import->at = 0;
        $import->round = (int) $import->round + 1;
        if (! ($import->counts['waits'] ?? 0) || $isLast && ! $import->joined) { break; }
        if (! $import->joined) { $import->isLast = $isLast = true; }
        $import->joined = 0;
    }
    // What is left answers something that is not in the archive: a comment by somebody else, or an idea
    if ($waits = (int) ($import->counts['waits'] ?? 0)) { $import->count('waits', -$waits); $import->count('left', $waits); }
    return true;
};

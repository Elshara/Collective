<?php
namespace Collective;

/**
 * Counts what has been done: made, replaced, same, left, waits, files.
 *
 *     $import = Thing::make('import', [], ada());
 *     $import->count('made'); $import->count('made'); $import->count('waits', -1);
 *     $import->counts  →  ['made' => 2, 'waits' => -1]
 */
return function (Import $import, string $what, int $number = 1): void {
    $counts = (array) $import->counts;
    $counts[$what] = ($counts[$what] ?? 0) + $number;
    $import->counts = $counts;
};

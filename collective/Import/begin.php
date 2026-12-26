<?php
namespace Collective;

/**
 * Notes that the next record is being worked on. If the server stops in the middle of it, because a picture is too large for
 * its memory, say, the next slice finds the note and tries again. After three times it returns false.
 *
 *     $import = make('import', ['at' => 5]);
 *     [$import->begin(), $import->begin(), $import->begin(), $import->begin()]  →  [true, true, true, false]
 *     $import->at = 6;
 *     $import->begin()  →  true
 */
return function (Import $import): bool {
    $file = $import->folder() . '/begun';
    $mark = "$import->pass " . (int) $import->at . ' ';
    $note = (string) @file_get_contents($file);
    $times = str_starts_with($note, $mark) ? (int) substr($note, strlen($mark)) : 0;
    file_put_contents($file, $mark . ($times + 1));
    return $times < 3;
};

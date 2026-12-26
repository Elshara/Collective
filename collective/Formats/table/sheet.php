<?php
namespace Collective;

/**
 * Returns the number of the table that is read: the one that was chosen, all of them (-1) if they belong together, or the
 * first one.
 *
 *     Formats::get('table')->sheet(file_called("kind;text\npost;Red", 'x.csv'))  →  0
 */
return function (Archive $files, array $about = []): int {
    $count = count(Sheet::names($files));
    if (is_numeric($about['sheet'] ?? null)) { return max(-1, min($count - 1, (int) $about['sheet'])); }
    if ($count < 2) { return 0; }
    for ($n = 0; $n < $count; $n++) { if (! in_array('kind', array_map('mb_strtolower', Formats::get('table')->head($files, $n)), true)) { return 0; } }
    return -1;
};

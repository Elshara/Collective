<?php
namespace Collective;

/**
 * Reads a table whose first row says what is in the columns: each row as [name of the column => value], the names in small
 * letters.
 *
 *     iterator_to_array(Sheet::keyed(file_called("Title,Post ID\nRoses,5\n", 'x.csv')), false)  →  [['title' => 'Roses', 'post id' => '5']]
 */
return function (Archive $files, int $sheet = 0): \Generator {
    $names = null;
    foreach (Sheet::rows($files, $sheet) as $row) {
        if ($names === null) { $names = array_map(static fn ($name) => mb_strtolower(trim((string) $name)), $row); continue; }
        $line = [];
        foreach ($names as $n => $name) { $line[$name] = (string) ($row[$n] ?? ''); }
        yield $line;
    }
};

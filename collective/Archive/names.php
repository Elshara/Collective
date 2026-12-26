<?php
namespace Collective;

/**
 * Returns the names of the files in an archive, all or those that fit a pattern.
 *
 *     $files = archive(['a.txt' => 'A', 'more/b.jpg' => 'B']);
 *     [$files->names(), $files->names('/\.jpg$/')]  →  [['a.txt', 'more/b.jpg'], ['more/b.jpg']]
 */
return function (Archive $files, string $pattern = ''): array {
    $names = array_map('strval', array_keys($files->entries()));
    return $pattern === '' ? $names : array_values(preg_grep($pattern, $names));
};

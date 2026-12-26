<?php
namespace Collective;

/**
 * Returns the titles of the columns of a table.
 *
 *     Formats::get('table')->head(file_called(" Title ;Text\nRoses;Red", 'x.csv'), 0)  →  ['Title', 'Text']
 */
return function (Archive $files, int $sheet): array {
    foreach (Sheet::rows($files, $sheet) as $row) { return array_map(static fn ($title) => trim((string) $title), $row); }
    return [];
};

<?php
namespace Collective;

/**
 * Reads the rows of a table one after the other: each a list of texts. $sheet is the number of the sheet, from 0.
 *
 *     iterator_to_array(Sheet::rows(file_called("Name;Colour\nIvy;\"green; dark\"\n", 'x.csv')), false)  →  [['Name', 'Colour'], ['Ivy', 'green; dark']]
 *     iterator_to_array(Sheet::rows(file_called('Hello', 'x.txt')), false)  →  throws
 */
return function (Archive $files, int $sheet = 0): \Generator {
    yield from match (Sheet::type($files)) {
        'xlsx' => Sheet::xlsx($files, $sheet),
        'ods' => Sheet::ods($files, $sheet),
        'csv' => Sheet::csv($files->take($files->names()[0])),
        default => throw new Problem(t('This is not a table.')),
    };
};

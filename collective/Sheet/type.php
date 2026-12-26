<?php
namespace Collective;

/**
 * Says which sort of table a file is: xlsx, ods, csv, or '' if it is none.
 *
 *     Sheet::type(archive(['xl/workbook.xml' => '<workbook/>']))  →  'xlsx'
 *     [Sheet::type(file_called("a;b\n1;2\n", 'x.csv')), Sheet::type(file_called('a', 'x.txt')), Sheet::type(archive(['a.txt' => '']))]  →  ['csv', '', '']
 */
return function (Archive $files): string {
    if (Archive::type($files->path) === 'zip') {
        if ($files->has('~^xl/workbook\.xml$~')) { return 'xlsx'; }
        return $files->has('/^content\.xml$/') && $files->has('/^mimetype$/') && str_contains($files->text('mimetype'), 'spreadsheet') ? 'ods' : '';
    }
    return preg_match('/\.(csv|tsv|tab)(\.gz)?$/i', $files->name) ? 'csv' : '';
};

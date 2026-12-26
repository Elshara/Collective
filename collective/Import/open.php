<?php
namespace Collective;

/**
 * Opens the files of an import.
 *
 *     make('import')->bring([[file_called('# Roses', 'a.md')->path, 'a.md']])->open()->text('a.md', 100)  →  '# Roses'
 *     make('import')->open()  →  throws
 */
return function (Import $import): Archive {
    if ($import->archive) { return $import->archive; }
    $path = Config::volatilePath("imports/$import->id/source");
    if (! is_file($path) && $import->web) { $import->bring([Import::fetch((string) $import->web)]); }
    if (! is_file($path)) { throw new Problem(t('The file is not there any more. Please choose it again.')); }
    return $import->archive = new Archive($path, (string) $import->called);
};

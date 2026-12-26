<?php
namespace Collective;

/**
 * Removes the working copies of an import: the archive that somebody has sent, and what was unpacked of it.
 *
 *     $import = make('import'); $import->bring([[picture(), 'a.png']]);
 *     $folder = $import->folder(); $before = is_file("$folder/source");
 *     $import->clear();
 *     [$before, is_dir($folder)]  →  [true, false]
 */
return function (Import $import): void {
    $folder = Config::volatilePath("imports/$import->id");
    if (! $import->id || ! is_dir($folder)) { return; }
    foreach (scandir($folder) as $name) { if ($name !== '.' && $name !== '..') { @unlink("$folder/$name"); } }
    @rmdir($folder);
    $import->archive = null;
};

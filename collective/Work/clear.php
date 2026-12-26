<?php
namespace Collective;

/**
 * Removes the working copies: the archive that somebody has sent, what was unpacked of it, or a package that is not needed
 * any more.
 *
 *     $import = make('import'); $import->bring([[picture(), 'a.png']]);
 *     $folder = $import->folder(); $before = is_file("$folder/source");
 *     $import->clear();
 *     [$before, is_dir($folder)]  →  [true, false]
 */
return function (Work $work): void {
    $folder = Config::volatilePath("work/$work->id");
    if (! $work->id || ! is_dir($folder)) { return; }
    foreach (scandir($folder) as $name) { if ($name !== '.' && $name !== '..') { @unlink("$folder/$name"); } }
    @rmdir($folder);
    if ($work instanceof Import) { $work->archive = null; }
};

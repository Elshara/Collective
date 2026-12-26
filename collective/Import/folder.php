<?php
namespace Collective;

/**
 * Returns the folder in which an import keeps what it works with. Nobody can reach it from outside.
 *
 *     $folder = make('import')->folder();
 *     [is_dir($folder), (bool) preg_match('~/imports/\d+$~', $folder)]  →  [true, true]
 */
return function (Import $import): string {
    if (! $import->id) { $import->save(); }
    Files::makeDirectory($folder = Config::volatilePath("imports/$import->id"));
    return $folder;
};

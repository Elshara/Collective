<?php
namespace Collective;

/**
 * Returns the folder in which a piece of work keeps what it needs. Nobody can reach it from outside.
 *
 *     $folder = make('import')->folder();
 *     [is_dir($folder), (bool) preg_match('~/work/\d+$~', $folder)]  →  [true, true]
 */
return function (Work $work): string {
    if (! $work->id) { $work->save(); }
    Files::makeDirectory($folder = Config::volatilePath("work/$work->id"));
    return $folder;
};

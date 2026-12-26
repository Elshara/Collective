<?php
namespace Collective;

/** Writes down which files have been taken over, and counts the comments of all things that were touched. */
return function (Import $import): void {
    $list = Config::volatilePath("work/$import->id/files");
    if ($import->taken && is_dir(dirname($list))) { file_put_contents($list, json_encode($import->taken, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); }
    foreach (array_keys($import->touched) as $id) { Thing::get($id)?->recount(); }
    $import->touched = [];
};

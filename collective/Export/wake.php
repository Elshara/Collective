<?php
namespace Collective;

/**
 * Prepares what a slice of the work needs: which things and which files are taken along. What an interrupted slice has
 * written after the last note is cut off.
 *
 *     $export = make('export', [], ada()); $export->append('x', 'abc'); $export->rest();
 *     file_put_contents($export->folder() . '/x', 'more', FILE_APPEND); clearstatcache(); $export->wake();
 *     file_get_contents($export->folder() . '/x')  →  'abc'
 */
return function (Export $export): void {
    $folder = $export->folder();
    clearstatcache();
    foreach ((array) $export->sizes as $name => $size) {
        if (is_file("$folder/$name") && filesize("$folder/$name") > $size) { $file = fopen("$folder/$name", 'r+b'); ftruncate($file, $size); fclose($file); }
    }
    $export->taken = [];
    $export->names = $export->used = null;
    foreach (isset($export->sizes['taken']) && is_file("$folder/taken") ? file("$folder/taken", FILE_IGNORE_NEW_LINES) : [] as $line) { [$key, $name] = explode("\t", $line); $export->taken[$key] = $name; }
    $export->chosen = is_file("$folder/ids") && filesize("$folder/ids") ? array_flip(array_map('intval', file("$folder/ids"))) : [];
};

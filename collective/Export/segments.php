<?php
namespace Collective;

/**
 * Returns of which pieces the finished file consists: [path, where to begin, length], one after the other. Pictures and files
 * are read from where they are.
 *
 *     $file = File::add(picture(), 'rose.png', ada()); make('photo', ['image' => $file], ada());
 *     $export = Export::begin(ada(), ['what' => 'mine'], 'archive')->work(5);
 *     $pieces = $export->segments();
 *     [count($pieces), array_sum(array_column($pieces, 2)) === $export->size]  →  [3, true]
 */
return function (Export $export): array {
    $folder = $export->folder();
    if (isset($export->grows[''])) { return [["$folder/" . $export->grows[''], 0, (int) $export->size]]; }
    $pieces = [];
    $from = 0;
    foreach (is_file("$folder/plan") ? file("$folder/plan", FILE_IGNORE_NEW_LINES) : [] as $line) {
        [$until, $size, $path] = explode(' ', $line, 3);
        $pieces[] = ["$folder/parcel", $from, (int) $until - $from];
        $pieces[] = [$path, 0, (int) $size];
        $from = (int) $until;
    }
    $pieces[] = ["$folder/parcel", $from, filesize("$folder/parcel") - $from];
    return $pieces;
};

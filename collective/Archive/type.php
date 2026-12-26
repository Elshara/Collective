<?php
namespace Collective;

/**
 * Says how several files have been put into one, by what the file begins with: zip, tar, gz, bz2, 7z, rar, or '' if it
 * is an ordinary file.
 *
 *     Archive::type(archive(['a.txt' => 'A'])->path)  →  'zip'
 *     Archive::type(picture())  →  ''
 */
return function (string $path): string {
    $head = (string) file_get_contents($path, false, null, 0, 512);
    foreach (['zip' => ["PK\3\4", "PK\5\6"], 'gz' => ["\x1f\x8b"], 'bz2' => ['BZh'], '7z' => ["7z\xBC\xAF\x27\x1C"], 'rar' => ["Rar!\x1a\x07"]] as $type => $starts) {
        foreach ($starts as $start) { if (str_starts_with($head, $start)) { return $type; } }
    }
    return substr($head, 257, 5) === 'ustar' ? 'tar' : '';
};

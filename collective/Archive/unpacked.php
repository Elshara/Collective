<?php
namespace Collective;

/**
 * Unpacks a file that has been made smaller with gzip, and returns what is in it: one file, or those of a TAR archive. The
 * copy is used again until it is cleaned away, so that work in several steps does not unpack it each time.
 *
 *     file_put_contents($path = empty_file(), gzencode('Hello'));
 *     $files = new Archive($path, 'roses.txt.gz');
 *     [array_keys($files->entries()), $files->text('roses.txt')]  →  [['roses.txt'], 'Hello']
 */
return function (Archive $files): array {
    $copy = Files::temporaryDirectory() . '/open-' . md5($files->path . filemtime($files->path) . filesize($files->path));
    if (! is_file($copy)) {
        $from = gzopen($files->path, 'rb');
        $to = fopen("$copy.new", 'wb');
        $most = max(200 * 1048576, min(50 * (int) filesize($files->path), 20 * 1024 * 1048576));
        for ($size = 0; ! gzeof($from);) {
            $part = gzread($from, 1048576);
            if ($part === false || $part === '') { break; }
            $size += strlen($part);
            if ($size > $most || fwrite($to, $part) !== strlen($part)) { fclose($to); @unlink("$copy.new"); throw new Problem(t('This archive becomes too large when it is unpacked.')); }
        }
        gzclose($from);
        fclose($to);
        rename("$copy.new", $copy);
    }
    if (Archive::type($copy) === 'tar') { return Archive::tar($copy); }
    return [preg_replace('/\.(gz|gzip)$/i', '', basename($files->name)) => ['size' => (int) filesize($copy), 'at' => 0, 'method' => 0, 'path' => $copy]];
};

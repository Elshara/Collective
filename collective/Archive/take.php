<?php
namespace Collective;

/**
 * Returns the path of a file from an archive: the file itself if there is only this one, otherwise a copy that disappears
 * when the work is done.
 *
 *     file_get_contents(archive(['a.txt' => 'Hello'])->take('a.txt'))  →  'Hello'
 *     $files = file_called('Hello', 'a.txt');
 *     $files->take('a.txt') === $files->path  →  true
 */
return function (Archive $files, string $name): string {
    $entry = $files->entries()[$name] ?? null;
    if ($entry && ($entry['at'] ?? null) === 0 && $entry['method'] === 0) { return $entry['path']; }
    $path = tempnam(Files::temporaryDirectory(), 'out-');
    register_shutdown_function(static function () use ($path) { if (is_file($path)) { @unlink($path); } });
    $file = fopen($path, 'wb');
    $free = @disk_free_space(dirname($path));
    if ($entry && $free && $entry['size'] > $free) { throw new Problem(t('There is not enough space on the server.')); }
    foreach ($files->parts($name) as $part) { if (fwrite($file, $part) !== strlen($part)) { throw new Problem(t('There is not enough space on the server.')); } }
    fclose($file);
    return $path;
};

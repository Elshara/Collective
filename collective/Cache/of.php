<?php
namespace Collective;

/**
 * Returns what has been kept under a name; if it is older than some seconds, it is made anew. While one person waits for
 * the new one, others get the old one. Where nothing could be made, it can be tried again earlier ($ifEmpty).
 *
 *     Cache::forget('test');
 *     $n = 0; $make = function () use (&$n) { return 'made ' . ++$n; };
 *     [Cache::of('test', 60, $make), Cache::of('test', 60, $make)]  →  ['made 1', 'made 1']
 *     Cache::of('test', -1, $make)  →  'made 2'
 *     Cache::of('test-b', 3600, fn () => '', 60);
 *     [Cache::of('test-b', 3600, $make, 60), Cache::of('test-b', 3600 - 100, $make, 60)]  →  ['', 'made 3']
 */
return function (string $name, int $seconds, \Closure $make, ?int $ifEmpty = null): string {
    $path = Config::privatePath('cache/' . preg_replace('/[^\w.-]+/', '-', $name));
    clearstatcache(true, $path);
    if (is_file($path) && filemtime($path) > time() - $seconds) { return (string) file_get_contents($path); }
    if (is_file($path)) { @touch($path); }
    $made = (string) $make();
    if (! is_dir(dirname($path))) { @mkdir(dirname($path), 0775, true); }
    // Written beside it first, so that nobody ever reads half of it
    if (@file_put_contents("$path.new", $made) === strlen($made)) { @rename("$path.new", $path); if ($made === '' && $ifEmpty !== null) { @touch($path, time() - $seconds + $ifEmpty); } }
    return $made;
};

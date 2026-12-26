<?php
namespace Collective;

/**
 * Forgets what has been kept under a name; "sitemap*" is everything that begins like this.
 *
 *     Cache::of('test-a', 60, fn () => 'old'); Cache::forget('test-*');
 *     Cache::of('test-a', 60, fn () => 'new')  →  'new'
 */
return function (string $name): void {
    foreach (glob(Config::volatilePath('cache/' . preg_replace('/[^\w.*-]+/', '-', $name))) ?: [] as $path) { @unlink($path); }
};

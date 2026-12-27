<?php
namespace Collective;

/**
 * Hands what the installation has made over to the user as whom the web server runs, if it was started by the administrator
 * of the server: otherwise the website could not write there.
 *
 *     Install::own([]);
 */
return function (?array $folders = null): void {
    if (! function_exists('posix_geteuid') || posix_geteuid() !== 0) { return; }
    $owner = (int) fileowner(NF_APP_BASE);
    $group = (int) filegroup(NF_APP_BASE);
    if ($owner === 0) { foreach (['www-data', 'apache', 'nginx', 'http', 'www', 'nobody'] as $name) { if ($found = posix_getpwnam($name)) { [$owner, $group] = [$found['uid'], $found['gid']]; break; } } }
    // A network that gets new versions by itself has to be able to change its own files
    foreach ($folders ?? (Fetch::origin(NF_APP_BASE)[0] !== '' ? [NF_APP_BASE] : [dirname(Config::path()), Files::root()]) as $folder) {
        $inside = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::SELF_FIRST);
        foreach ([$folder, ...array_map('strval', iterator_to_array($inside, false))] as $path) { @chown($path, $owner); @chgrp($path, $group); }
    }
};

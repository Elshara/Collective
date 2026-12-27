<?php
namespace Collective;

/**
 * Goes on as the user to whom the network belongs, if the administrator of the server gives the command: otherwise the
 * network could not change what has been written meanwhile. Returns whether that was necessary.
 *
 *     Terminal::belong(1, 1)  →  false
 */
return function (?int $user = null, ?int $owner = null): bool {
    if (! function_exists('posix_seteuid')) { return false; }
    $user ??= posix_geteuid();
    $folder = dirname(Config::path());
    $owner ??= is_dir($folder) ? (int) fileowner(is_file(Config::path()) ? Config::path() : $folder) : 0;
    if ($user !== 0 || $owner === 0) { return false; }
    $group = posix_getpwuid($owner)['gid'] ?? (int) filegroup($folder);
    return posix_setegid($group) && posix_seteuid($owner);
};

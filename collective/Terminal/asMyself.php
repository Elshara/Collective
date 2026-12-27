<?php
namespace Collective;

/**
 * Does something as the user who gives the command, even if the network runs as another one; see belong.php.
 *
 *     Terminal::asMyself(static fn () => 'done')  →  'done'
 */
return function (\Closure $do): mixed {
    $now = function_exists('posix_seteuid') ? posix_geteuid() : 0;
    $isOther = $now !== 0 && function_exists('posix_getuid') && posix_getuid() !== $now;
    if ($isOther) { posix_seteuid(posix_getuid()); }
    try { return $do(); } finally { if ($isOther) { posix_seteuid($now); } }
};

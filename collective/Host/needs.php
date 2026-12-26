<?php
namespace Collective;

/**
 * Makes sure that parts of PHP are there before something is done with them, and otherwise says how to add them.
 *
 *     Host::needs('json')  →  null
 *     Host::needs('json', 'magic')  →  throws
 */
return function (string ...$parts): void {
    $missing = Host::lacks(...$parts);
    if ($missing) { throw new Problem(t('This host cannot do that yet, because a part of PHP is missing.') . ' ' . Host::says('part', ['name' => $missing]), '', 501); }
};

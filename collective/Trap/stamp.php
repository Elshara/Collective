<?php
namespace Collective;

/**
 * Returns when a form has been made, signed so that nobody can change it.
 *
 *     Trap::stamp(1000) === Trap::stamp(1000)  →  true
 */
return function (?int $time = null): string {
    $time ??= time();
    return $time . '.' . Crypto::sign((string) $time, 'form');
};

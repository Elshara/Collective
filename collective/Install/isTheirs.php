<?php
namespace Collective;

/**
 * Whether somebody knows the code from the file, so that the website is theirs.
 *
 *     [Install::isTheirs(' ' . strtoupper(Install::code())), Install::isTheirs('0123456789'), Install::isTheirs(['x']), Install::isTheirs(null)]  →  [true, false, false, false]
 *     unlink(Install::codePath());
 */
return function (mixed $code): bool {
    return hash_equals(Install::code(), strtolower(trim(is_string($code) ? $code : '')));
};

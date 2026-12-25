<?php
namespace Collective;

/**
 * Makes a new secret for an app.
 *
 *     preg_match('/^[A-Z2-7]{32}$/D', Second::secret())  →  1
 */
return function (): string {
    $secret = '';
    foreach (str_split(random_bytes(32)) as $byte) { $secret .= 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[ord($byte) & 31]; }
    return $secret;
};

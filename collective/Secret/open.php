<?php
namespace Collective;

/**
 * Decrypts a text, or returns null if it has been changed or belongs to another installation.
 *
 *     Secret::open('nonsense')  →  null
 */
return function (?string $sealed): ?string {
    $text = Crypto::open($sealed, Config::key('secrets'));
    return is_string($text) ? $text : null;
};

<?php
namespace Collective;

/**
 * Encrypts a text with the key of the installation.
 *
 *     Secret::open(Secret::seal('hunter2'))  →  'hunter2'
 *     str_contains(Secret::seal('hunter2'), 'hunter2')  →  false
 */
return function (string $text): string {
    return Crypto::seal($text, Config::key('secrets'));
};

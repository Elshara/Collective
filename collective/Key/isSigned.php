<?php
namespace Collective;

/**
 * Checks a signature of 64 bytes (ES256), as Key::signed() makes it.
 *
 *     Key::isSigned('hello', 'nonsense', Key::pair()['public'])  →  false
 */
return function (string $text, string $signature, string $public): bool {
    if (strlen($signature) !== 64) { return false; }
    $number = static function (string $bytes): string { $bytes = ltrim($bytes, "\0"); if ($bytes === '' || ord($bytes[0]) > 127) { $bytes = "\0$bytes"; } return "\x02" . chr(strlen($bytes)) . $bytes; };
    $both = $number(substr($signature, 0, 32)) . $number(substr($signature, 32));
    return openssl_verify($text, "\x30" . chr(strlen($both)) . $both, $public, OPENSSL_ALGO_SHA256) === 1;
};

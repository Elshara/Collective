<?php
namespace Collective;

/**
 * Signs a text with a private key of the sort "ec" and returns the 64 bytes that web standards ask for (ES256), instead of
 * the longer form that OpenSSL makes.
 *
 *     $pair = Key::pair();
 *     strlen(Key::signed('hello', $pair['private']))  →  64
 *     Key::isSigned('hello', Key::signed('hello', $pair['private']), $pair['public'])  →  true
 *     Key::isSigned('hullo', Key::signed('hello', $pair['private']), $pair['public'])  →  false
 */
return function (string $text, string $private): string {
    if (! openssl_sign($text, $der, $private, OPENSSL_ALGO_SHA256)) { throw new \RuntimeException('OpenSSL cannot sign: ' . openssl_error_string()); }
    // 30 length 02 length r 02 length s: two numbers, with a zero in front if they would look negative
    $length = ord($der[3]);
    $r = ltrim(substr($der, 4, $length), "\0");
    $s = ltrim(substr($der, 6 + $length), "\0");
    return str_pad($r, 32, "\0", STR_PAD_LEFT) . str_pad($s, 32, "\0", STR_PAD_LEFT);
};

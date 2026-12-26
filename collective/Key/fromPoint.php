<?php
namespace Collective;

/**
 * Makes a public key (PEM) of the 65 bytes that a browser sends; with the secret number, the private key as well.
 *
 *     $pair = Key::pair();
 *     Key::fromPoint(Key::point($pair['public'])) === $pair['public']  →  true
 *     Key::fromPoint('too short')  →  throws
 */
return function (string $point, ?string $secret = null): string {
    if (strlen($point) !== 65 || $point[0] !== "\x04") { throw new \InvalidArgumentException('Not a point of the curve P-256'); }
    if ($secret === null) {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $point), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }
    return "-----BEGIN EC PRIVATE KEY-----\n" . chunk_split(base64_encode(hex2bin('30770201010420') . str_pad($secret, 32, "\0", STR_PAD_LEFT) . hex2bin('a00a06082a8648ce3d030107a144034200') . $point), 64, "\n") . "-----END EC PRIVATE KEY-----\n";
};

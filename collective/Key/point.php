<?php
namespace Collective;

/**
 * Returns a public or private key of the sort "ec" as the 65 bytes that browsers use: 4, x and y.
 *
 *     $pair = Key::pair();
 *     [strlen(Key::point($pair['public'])), Key::point($pair['public'])[0], Key::point($pair['private']) === Key::point($pair['public'])]  →  [65, "\x04", true]
 */
return function (string $pem): string {
    $key = str_contains($pem, 'PRIVATE') ? openssl_pkey_get_private($pem) : openssl_pkey_get_public($pem);
    $ec = $key ? openssl_pkey_get_details($key)['ec'] ?? null : null;
    if (! $ec) { throw new \InvalidArgumentException('Not a key of the sort "ec"'); }
    return "\x04" . str_pad($ec['x'], 32, "\0", STR_PAD_LEFT) . str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
};

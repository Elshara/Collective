<?php
namespace Collective;

/**
 * Makes a new pair of keys: "ec" (P-256, short and fast) or "rsa" (2048 bits, which older servers understand). Both are
 * returned as text (PEM).
 *
 *     $pair = Key::pair('ec');
 *     [str_contains($pair['private'], 'PRIVATE KEY'), str_contains($pair['public'], 'PUBLIC KEY')]  →  [true, true]
 *     openssl_sign('hello', $signature, $pair['private'], OPENSSL_ALGO_SHA256);
 *     openssl_verify('hello', $signature, $pair['public'], OPENSSL_ALGO_SHA256)  →  1
 */
return function (string $type = 'ec'): array {
    $options = ['config' => Key::config()] + ($type === 'rsa' ? ['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048] : ['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
    $key = openssl_pkey_new($options);
    if (! $key || ! openssl_pkey_export($key, $private, null, $options)) { throw new \RuntimeException('OpenSSL cannot make keys here: ' . openssl_error_string()); }
    return ['private' => $private, 'public' => openssl_pkey_get_details($key)['key']];
};

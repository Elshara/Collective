<?php
namespace Collective;

/**
 * Encrypts a message so that only the browser that has asked for it can read it (RFC 8291). $pair and $salt are only given
 * by tests; otherwise they are new for each message.
 *
 *     $bytes = fn ($text) => Crypto::decode($text);
 *     $point = $bytes('BP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A8');
 *     $pair = ['private' => Key::fromPoint($point, $bytes('yfWPiYE-n46HLnH0KqZOF1fJJU3MYrct3AELtAQ-oRw')), 'public' => Key::fromPoint($point)];
 *     $theirs = $bytes('BCVxsr7N_eNgVRqvHtD0zTZsEc6-VV-JvLexhqUzORcxaOzi6-AYWXvTBHm4bjyPjs7Vd8pZGH6SRpkNtoIAiw4');
 *     $sealed = Push::sealed('When I grow up, I want to be a watermelon', $theirs, $bytes('BTBZMqHH6r4Tts7J_aSIgg'), $pair, $bytes('DGv6ra1nlYgDCS1FRnbzlw'));
 *     Crypto::encode($sealed)  →  'DGv6ra1nlYgDCS1FRnbzlwAAEABBBP4z9KsN6nGRTbVYI_c7VJSPQTBtkgcy27mlmlMoZIIgDll6e3vCYLocInmYWAmS6TlzAC8wEqKK6PBru3jl7A_yl95bQpu6cVPTpK4Mqgkf1CXztLVBSt2Ks3oZwbuwXPXLWyouBWLVWGNWQexSgSxsj_Qulcy4a-fN'
 */
return function (string $text, string $theirs, string $secret, ?array $pair = null, ?string $salt = null): string {
    $pair ??= Key::pair('ec');
    $salt ??= random_bytes(16);
    $own = Key::point($pair['public']);
    $shared = openssl_pkey_derive(Key::fromPoint($theirs), $pair['private'], 32);
    if (! $shared) { throw new \RuntimeException('OpenSSL cannot agree on a key: ' . openssl_error_string()); }
    $key = hash_hkdf('sha256', $shared, 32, "WebPush: info\0" . $theirs . $own, $secret);
    $code = hash_hkdf('sha256', $key, 16, "Content-Encoding: aes128gcm\0", $salt);
    $nonce = hash_hkdf('sha256', $key, 12, "Content-Encoding: nonce\0", $salt);
    $sealed = openssl_encrypt($text . "\x02", 'aes-128-gcm', $code, OPENSSL_RAW_DATA, $nonce, $tag);
    return $salt . pack('N', 4096) . chr(65) . $own . $sealed . $tag;
};

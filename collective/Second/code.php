<?php
namespace Collective;

/**
 * Works out the code that an app shows for a secret at a time, as in RFC 6238.
 *
 *     Second::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 59)  →  '287082'
 *     Second::code('GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ', 1111111109)  →  '081804'
 */
return function (string $secret, int $time): string {
    $bits = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $secret))) as $letter) { $bits .= str_pad(decbin((int) strpos('ABCDEFGHIJKLMNOPQRSTUVWXYZ234567', $letter)), 5, '0', STR_PAD_LEFT); }
    $key = implode('', array_map(static fn ($byte) => chr((int) bindec($byte)), array_filter(str_split($bits, 8), static fn ($byte) => strlen($byte) === 8)));
    $hash = hash_hmac('sha1', pack('J', intdiv($time, 30)), $key, true);
    $from = ord($hash[19]) & 15;
    return str_pad((string) ((unpack('N', substr($hash, $from, 4))[1] & 0x7fffffff) % 1000000), 6, '0', STR_PAD_LEFT);
};

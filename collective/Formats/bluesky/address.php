<?php
namespace Collective;

/**
 * Writes the address of a piece of data as Bluesky does it, with small letters and digits.
 *
 *     Formats::get('bluesky')->address(hex2bin('01711220' . hash('sha256', 'x')))  →  'bafyreibnoelefnzgwbcacyt4vh52ymxvzbjq7mmqhtcnwarfq4lzegsiqe'
 */
return function (string $bytes): string {
    $letters = 'abcdefghijklmnopqrstuvwxyz234567';
    $text = 'b';
    $bits = $count = 0;
    foreach (str_split($bytes) as $byte) {
        $bits = ($bits << 8 | ord($byte)) & 0xFFFFF;
        for ($count += 8; $count >= 5; $count -= 5) { $text .= $letters[$bits >> $count - 5 & 31]; }
    }
    return $count ? $text . $letters[$bits << 5 - $count & 31] : $text;
};

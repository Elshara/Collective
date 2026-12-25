<?php
namespace Collective;

/**
 * Adds two whole numbers that may be larger than those a computer can calculate with.
 *
 *     Money::plus('999', '1')  →  '1000'
 *     Money::plus('99999999999999999999', '1')  →  '100000000000000000000'
 */
return function (string $a, string $b): string {
    $length = max(strlen($a), strlen($b));
    $a = str_pad($a, $length, '0', STR_PAD_LEFT);
    $b = str_pad($b, $length, '0', STR_PAD_LEFT);
    $sum = '';
    for ($i = $length - 1, $carry = 0; $i >= 0; $i--) {
        $digit = (int) $a[$i] + (int) $b[$i] + $carry;
        $sum = $digit % 10 . $sum;
        $carry = intdiv($digit, 10);
    }
    return ltrim(($carry ?: '') . $sum, '0') ?: '0';
};

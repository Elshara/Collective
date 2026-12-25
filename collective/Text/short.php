<?php
namespace Collective;

/**
 * Writes a large number in little space, as in "12K likes".
 *
 *     Text::short(950)  →  '950'
 *     Text::short(1234)  →  '1.2K'
 *     Text::short(2000000)  →  '2M'
 */
return function (int $number): string {
    foreach ([1000000000 => 'B', 1000000 => 'M', 1000 => 'K'] as $size => $letter) {
        if (abs($number) >= $size) { return Text::number(round($number / $size, abs($number) < 10 * $size ? 1 : 0)) . $letter; }
    }
    return Text::number($number);
};

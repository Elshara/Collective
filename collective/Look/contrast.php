<?php
namespace Collective;

/**
 * Returns how well one colour can be read on another: from 1 (not at all) to 21 (black on white). Texts need 4.5.
 *
 *     Look::contrast('#000', '#fff')  →  21.0
 *     Look::contrast('#777777', '#ffffff') < 4.5  →  true
 */
return function (string $one, string $other): float {
    $light = static function (string $colour): float {
        $colour = ltrim($colour, '#');
        if (strlen($colour) === 3) { $colour = $colour[0] . $colour[0] . $colour[1] . $colour[1] . $colour[2] . $colour[2]; }
        $sum = 0;
        foreach ([.2126, .7152, .0722] as $n => $share) { $value = hexdec(substr($colour, 2 * $n, 2)) / 255; $sum += $share * ($value <= .03928 ? $value / 12.92 : (($value + .055) / 1.055) ** 2.4); }
        return $sum;
    };
    [$a, $b] = [$light($one), $light($other)];
    return round((max($a, $b) + .05) / (min($a, $b) + .05), 2);
};

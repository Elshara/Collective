<?php
namespace Collective;

/**
 * Returns the first number in a text, however it is written: 1,234.5 or 1.234,5 or 1 234,5. Null if there is none.
 *
 *     array_map([Text::class, 'amount'], ['42 km', '1,234.5', '1.234,5 €', '3,5', '10,000', '12 000', 'about -7', 'many'])  →  [42.0, 1234.5, 1234.5, 3.5, 10000.0, 12000.0, -7.0, null]
 */
return function (string $text): ?float {
    if (! preg_match('/-?\d+(?:[ \x{a0}\x{202f}\'’.,]\d+)*/u', $text, $match)) { return null; }
    $number = preg_replace('/[ \x{a0}\x{202f}\'’]/u', '', $match[0]);
    // The last sign of two different ones divides off the fraction; a single one does unless three digits follow
    $sign = max((int) strrpos($number, '.'), (int) strrpos($number, ','));
    if ($sign) {
        $other = $number[$sign] === '.' ? ',' : '.';
        $isFraction = str_contains($number, $other) || substr_count($number, $number[$sign]) === 1 && strlen($number) - $sign - 1 !== 3;
        $number = $isFraction ? str_replace([',', '.'], '', substr($number, 0, $sign)) . '.' . substr($number, $sign + 1) : str_replace([',', '.'], '', $number);
    }
    return (float) $number;
};

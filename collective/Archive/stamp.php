<?php
namespace Collective;

/**
 * Returns a time as ZIP archives write it: two numbers, for the time and for the day.
 *
 *     Archive::stamp(gmmktime(12, 30, 10, 5, 1, 2024))  →  [25541, 22689]
 */
return static function (int $time): array {
    return [(int) gmdate('H', $time) << 11 | (int) gmdate('i', $time) << 5 | (int) gmdate('s', $time) >> 1, max(0, (int) gmdate('Y', $time) - 1980) << 9 | (int) gmdate('n', $time) << 5 | (int) gmdate('j', $time)];
};

<?php
namespace Collective;

/**
 * Returns how many seconds a unit of time has, as people write it, or nothing if it is none. Months and years are as long as they are on average.
 *
 *     array_map(static fn ($word) => Time::unit($word), ['s', 'min', 'hours', 'day', 'Weeks'])  →  [1, 60, 3600, 86400, 604800]
 *     [Time::unit('month') * 12 === Time::unit('year'), Time::unit('beans')]  →  [true, null]
 */
return function (string $word): ?int {
    $word = mb_strtolower($word);
    foreach ([1 => ['s', 'sec', 'secs', 'second', 'seconds'], 60 => ['m', 'min', 'mins', 'minute', 'minutes'], 3600 => ['h', 'hr', 'hrs', 'hour', 'hours'], 86400 => ['d', 'day', 'days'],
        604800 => ['w', 'week', 'weeks'], 2629800 => ['month', 'months'], 31557600 => ['y', 'year', 'years']] as $seconds => $words) {
        // The words of the language in which somebody reads count as well
        foreach ($words as $one) { if ($word === $one || strlen($one) > 3 && $word === mb_strtolower(t($one))) { return $seconds; } }
    }
    return null;
};

<?php
namespace Collective;

/**
 * Writes how long something takes in the way that programs read it.
 *
 *     [Time::period(75), Time::period(3605), Time::period(120), Time::period(0)]  →  ['PT1M15S', 'PT1H5S', 'PT2M', null]
 */
return function (int $seconds): ?string {
    if ($seconds <= 0) { return null; }
    [$hours, $minutes, $rest] = [intdiv($seconds, 3600), intdiv($seconds, 60) % 60, $seconds % 60];
    return 'PT' . ($hours ? "{$hours}H" : '') . ($minutes ? "{$minutes}M" : '') . ($rest ? "{$rest}S" : '');
};

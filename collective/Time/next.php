<?php
namespace Collective;

/**
 * Returns when something that repeats happens next after a certain time. "first" is when it happened for the first time, so
 * that something on the 31st stays on the last day of shorter months.
 *
 *     Time::iso(Time::next(Time::read('2026-01-05 18:00'), 'weekly', Time::read('2026-02-20')))  →  '2026-02-23T18:00:00Z'
 *     Time::iso(Time::next(Time::read('2026-01-31 18:00'), 'monthly', Time::read('2026-02-01')))  →  '2026-02-28T18:00:00Z'
 *     Time::iso(Time::next(Time::read('2026-01-31 18:00'), 'monthly', Time::read('2026-03-01')))  →  '2026-03-31T18:00:00Z'
 *     Time::iso(Time::next(Time::read('2024-02-29 08:00'), 'yearly', Time::read('2024-06-01')))  →  '2025-02-28T08:00:00Z'
 *     Time::next(100, 'never', 200)  →  null
 */
return function (int $first, string $repeats, int $after, ?\DateTimeZone $zone = null): ?int {
    $start = (new \DateTimeImmutable("@$first"))->setTimezone($zone ?? Time::zone());
    $days = ['daily' => 1, 'weekly' => 7, 'fortnightly' => 14][$repeats] ?? 0;
    $months = ['monthly' => 1, 'quarterly' => 3, 'yearly' => 12][$repeats] ?? 0;
    if (! $days && ! $months) { return null; }
    if ($first > $after) { return $first; }
    // Close to it in one step, then one by one
    for ($n = max(1, (int) floor(($after - $first) / (86400 * ($days ?: $months * 31))) - 1); ; $n++) {
        if ($days) { $time = $start->modify('+' . $n * $days . ' days'); }
        else {
            $month = $start->modify('first day of this month')->modify('+' . $n * $months . ' months');
            $time = $month->setDate((int) $month->format('Y'), (int) $month->format('n'), min((int) $start->format('j'), (int) $month->format('t')));
        }
        if ($time->getTimestamp() > $after) { return $time->getTimestamp(); }
    }
};

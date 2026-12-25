<?php
namespace Collective;

/**
 * Returns the time that somebody has entered, or null if it is not one. Without a time zone, that of the person counts.
 *
 *     Time::read('1970-01-02')  →  86400
 *     Time::read('1970-01-01T01:00')  →  3600
 *     Time::read('1970-01-01T01:00:00+01:00')  →  0
 *     Time::read('-1 day', 86400 * 3)  →  172800
 *     Time::read('2026-02-31')  →  null
 *     Time::read('soon-ish')  →  null
 */
return function (string $text, ?int $now = null): ?int {
    $text = trim($text);
    if ($text === '' || strlen($text) > 100) { return null; }
    try {
        if (preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $text, $date)) { return checkdate((int) $date[2], (int) $date[3], (int) $date[1]) ? (new \DateTimeImmutable($text, Time::zone()))->getTimestamp() : null; }
        // Everything else is counted from now: "+2 weeks", "next friday 18:00"
        $time = @(new \DateTimeImmutable('@' . ($now ?? time())))->setTimezone(Time::zone())->modify($text);
        return $time ? $time->getTimestamp() : null;
    } catch (\Exception $e) { return null; }
};

<?php
namespace Collective;

/**
 * Describes a time zone for a calendar: when clocks change, from the year before a time to some years after it. Repeating
 * events need it, so that they stay at the same hour in summer and in winter.
 *
 *     $zone = Formats::get('ics')->zone(new \DateTimeZone('Europe/Berlin'), 1800000000);
 *     [str_contains($zone, "TZID:Europe/Berlin\r\n"), str_contains($zone, "BEGIN:DAYLIGHT\r\nDTSTART:20270328T020000\r\nTZOFFSETFROM:+0100\r\nTZOFFSETTO:+0200\r\nTZNAME:CEST\r\n")]  →  [true, true]
 */
return function (\DateTimeZone $zone, int $time): string {
    $offset = static fn (int $seconds) => ($seconds < 0 ? '-' : '+') . sprintf('%02d%02d', intdiv(abs($seconds), 3600), intdiv(abs($seconds) % 3600, 60));
    $changes = $zone->getTransitions($time - 366 * 86400, $time + 5 * 366 * 86400) ?: [];
    $text = "BEGIN:VTIMEZONE\r\nTZID:" . $zone->getName() . "\r\n";
    $before = $changes[0]['offset'] ?? 0;
    foreach ($changes ?: [['ts' => 0, 'offset' => 0, 'isdst' => false, 'abbr' => 'UTC']] as $change) {
        $name = $change['isdst'] ? 'DAYLIGHT' : 'STANDARD';
        $text .= "BEGIN:$name\r\nDTSTART:" . gmdate('Ymd\THis', $change['ts'] + $before) . "\r\nTZOFFSETFROM:" . $offset($before) . "\r\nTZOFFSETTO:" . $offset($change['offset']) . "\r\nTZNAME:{$change['abbr']}\r\nEND:$name\r\n";
        $before = $change['offset'];
    }
    return $text . "END:VTIMEZONE\r\n";
};

<?php
namespace Collective;

/**
 * Begins a calendar.
 *
 *     str_starts_with(Formats::get('ics')->begin(['title' => 'Events']), "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n")  →  true
 */
return function (array $about): string {
    $line = Formats::get('ics')->part('line');
    $title = (string) ($about['title'] ?? '');
    return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\n" . $line('PRODID', '-//Collective//' . COLLECTIVE_VERSION . '//EN', false) . "CALSCALE:GREGORIAN\r\nMETHOD:PUBLISH\r\n" . $line('NAME', $title) . $line('X-WR-CALNAME', $title) . $line('DESCRIPTION', (string) ($about['about'] ?? '')) . $line('X-WR-CALDESC', (string) ($about['about'] ?? ''))
        . $line('URL', $about['address'] ?? null, false) . "REFRESH-INTERVAL;VALUE=DURATION:PT1H\r\nX-PUBLISHED-TTL:PT1H\r\n";
};

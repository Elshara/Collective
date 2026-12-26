<?php
namespace Collective;

/**
 * Writes an event for a calendar. What has no date is left out.
 *
 *     $event = make('event', ['title' => 'Picnic', 'time' => ['from' => 1800000000, 'to' => 1800003600], 'spot' => ['address' => 'Park, Rome', 'latitude' => 41.9, 'longitude' => 12.5]], ada());
 *     $text = Format::write(Formats::get('ics'), [$event, make('post')]);
 *     substr_count($text, 'BEGIN:VEVENT')  →  1
 *     [str_contains($text, "DTSTART:20270115T080000Z\r\n"), str_contains($text, "LOCATION:Park\\, Rome\r\n"), str_contains($text, "GEO:41.9;12.5\r\n")]  →  [true, true, true]
 *     $event->repeats = 'fortnightly'; $event->author()->time_zone = 'Europe/Rome';
 *     $text = Format::write(Formats::get('ics'), [$event]);
 *     [str_contains($text, "DTSTART;TZID=Europe/Rome:20270115T090000\r\n"), str_contains($text, "RRULE:FREQ=WEEKLY;INTERVAL=2\r\n")]  →  [true, true]
 *     $event->time = ['from' => 1799971200, 'to' => 1800057599, 'whole' => true]; $event->repeats = null; $event->author()->time_zone = 'UTC';
 *     str_contains(Format::write(Formats::get('ics'), [$event]), "DTSTART;VALUE=DATE:20270115\r\nDTEND;VALUE=DATE:20270116\r\n")  →  true
 */
return function (Thing $thing, array $about): string {
    $from = (int) ($thing->time['from'] ?? 0);
    if (! $from) { return ''; }
    $to = (int) ($thing->time['to'] ?? 0);
    $ics = Formats::get('ics');
    $line = $ics->part('line');
    $author = $thing->author();
    $name = (string) ($author->time_zone ?: Setting::get('time_zone', 'UTC'));
    $zone = new \DateTimeZone(in_array($name, \DateTimeZone::listIdentifiers(), true) ? $name : 'UTC');
    $rule = ['daily' => 'FREQ=DAILY', 'weekly' => 'FREQ=WEEKLY', 'fortnightly' => 'FREQ=WEEKLY;INTERVAL=2', 'monthly' => 'FREQ=MONTHLY', 'yearly' => 'FREQ=YEARLY'][(string) $thing->repeats] ?? '';
    $local = static fn (int $time, string $format) => (new \DateTimeImmutable("@$time"))->setTimezone($zone)->format($format);
    if ($rule === 'FREQ=MONTHLY' && ($day = (int) $local((int) ($thing->first ?: $from), 'j')) > 28) { $rule .= ';BYMONTHDAY=' . implode(',', range(28, $day)) . ';BYSETPOS=-1'; } // the last day of shorter months
    $before = '';
    if (! empty($thing->time['whole'])) { $when = $line('DTSTART;VALUE=DATE', $local($from, 'Ymd'), false) . $line('DTEND;VALUE=DATE', $local(($to ?: $from + 86399) + 1, 'Ymd'), false); }
    elseif ($rule !== '' && $zone->getName() !== 'UTC') {
        $before = $ics->zone($zone, $from);
        $when = $line('DTSTART;TZID=' . $zone->getName(), $local($from, 'Ymd\THis'), false) . ($to ? $line('DTEND;TZID=' . $zone->getName(), $local($to, 'Ymd\THis'), false) : '');
    } else { $when = $line('DTSTART', gmdate('Ymd\THis\Z', $from), false) . ($to ? $line('DTEND', gmdate('Ymd\THis\Z', $to), false) : ''); }
    $spot = (array) $thing->spot;
    $text = Markup::written($thing->text, 'plain');
    return $before . "BEGIN:VEVENT\r\n" . $line('UID', "$thing->kind-$thing->id@" . Request::host(), false) . $line('DTSTAMP', gmdate('Ymd\THis\Z', max($thing->changed, $thing->created)), false) . $line('LAST-MODIFIED', gmdate('Ymd\THis\Z', max($thing->changed, $thing->created)), false) . $when . $line('RRULE', $rule, false)
        . $line('SUMMARY', $thing->headline(200)) . $line('DESCRIPTION', trim($text . "\n" . $thing->url(true))) . $line('LOCATION', (string) ($spot['address'] ?? '') ?: (string) $thing->online) . (isset($spot['latitude']) ? $line('GEO', "$spot[latitude];$spot[longitude]", false) : '')
        . $line('URL', $thing->url(true), false) . $line('CATEGORIES', implode(',', array_map(static fn ($tag) => strtr($tag, [',' => ' ', ';' => ' ']), $thing->tags())), false) . ($thing->picture === '' ? '' : $line('IMAGE;VALUE=URI', str_starts_with($thing->picture, '/') ? Request::origin() . $thing->picture : $thing->picture, false)) . "END:VEVENT\r\n";
};

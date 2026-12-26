<?php
namespace Collective;

/**
 * Reads the events of a calendar.
 *
 *     $event = make('event', ['title' => 'Picnic, big', 'text' => '<p>Bring <b>cake</b></p>', 'time' => ['from' => 1800000000, 'to' => 1800003600], 'spot' => ['address' => 'Park; Rome', 'latitude' => 41.9, 'longitude' => 12.5], 'repeats' => 'fortnightly'], ada());
 *     $file = file_called(Format::write(Formats::get('ics'), [$event]), 'mine.ics');
 *     $one = iterator_to_array(Formats::get('ics')->read($file), false)[0];
 *     [$one['kind'], $one['title'], $one['values']]  →  ['event', 'Picnic, big', ['time' => ['from' => 1800000000, 'to' => 1800003600], 'repeats' => 'fortnightly', 'where' => 'spot', 'spot' => ['address' => 'Park; Rome', 'latitude' => 41.9, 'longitude' => 12.5]]]
 *     $file = file_called("BEGIN:VCALENDAR\nBEGIN:VTIMEZONE\nTZID:X\nEND:VTIMEZONE\nBEGIN:VEVENT\nUID:5\nSUMMARY:Day\nDTSTART;VALUE=DATE:20270115\nDTEND;VALUE=DATE:20270117\nLOCATION:https://meet.example/x\nEND:VEVENT\nBEGIN:VEVENT\nUID:6\nSUMMARY:Rome\nDTSTART;TZID=Europe/Rome:20270115T090000\nDURATION:PT1H30M\nEND:VEVENT\nEND:VCALENDAR\n", 'x.ics');
 *     [$one, $two] = iterator_to_array(Formats::get('ics')->read($file), false);
 *     [$one['values'], $two['values']]  →  [['time' => ['from' => 1799971200, 'to' => 1800143999, 'whole' => true], 'where' => 'online', 'online' => 'https://meet.example/x'], ['time' => ['from' => 1800000000, 'to' => 1800005400]]]
 */
return function (Archive $files): \Generator {
    $time = static function (array $facts, string $text): ?int {
        if (! preg_match('/^(\d{4})(\d\d)(\d\d)(?:T(\d\d)(\d\d)(\d\d)?(Z)?)?/', trim($text), $part)) { return null; }
        $name = $facts['TZID'] ?? '';
        $zone = null;
        if (isset($part[7])) { $zone = 'UTC'; }
        elseif (in_array($name, \DateTimeZone::listIdentifiers(\DateTimeZone::ALL_WITH_BC), true)) { $zone = $name; }
        elseif ($name !== '' && class_exists('IntlTimeZone')) { $zone = \IntlTimeZone::getIDForWindowsID($name) ?: null; }
        try { return (new \DateTimeImmutable("$part[1]-$part[2]-$part[3] " . (isset($part[4]) ? "$part[4]:$part[5]" : '00:00'), $zone ? new \DateTimeZone($zone) : Time::zone()))->getTimestamp(); } catch (\Exception $e) { return null; }
    };
    $rules = ['DAILY' => 'daily', 'WEEKLY' => 'weekly', 'MONTHLY' => 'monthly', 'YEARLY' => 'yearly'];
    $one = null;
    $inside = 0;
    foreach (Formats::get('ics')->lines($files) as [$name, $facts, $value]) {
        if ($name === 'BEGIN') { if (strtoupper($value) === 'VEVENT') { $one = ['kind' => 'event', 'values' => []]; $inside = 0; } elseif ($one) { $inside++; } continue; }
        if (! $one) { continue; }
        if ($name === 'END' && strtoupper($value) !== 'VEVENT') { $inside--; continue; }
        if ($inside > 0) { continue; } // reminders inside of an event
        $values = &$one['values'];
        if ($name === 'END') {
            if (! empty($values['time']['whole'])) { $values['time'] = ['from' => $values['time']['from'], 'to' => ($values['time']['to'] ?? $values['time']['from'] + 86400) - 1, 'whole' => true]; }
            if (isset($one['lasts'], $values['time']['from'])) { $values['time']['to'] = $values['time']['from'] + $one['lasts']; }
            unset($one['lasts']);
            if (isset($values['time']['from'])) { yield $one + ['id' => $values['time']['from'] . ($one['title'] ?? ''), 'title' => '']; }
            unset($values);
            $one = null;
            continue;
        }
        if ($name === 'DTSTART' || $name === 'DTEND') { $values['time'][$name === 'DTSTART' ? 'from' : 'to'] = $time($facts, $value); if (($facts['VALUE'] ?? '') === 'DATE' || strlen(trim($value)) === 8) { $values['time']['whole'] = true; } }
        elseif ($name === 'DURATION' && preg_match('/^P(?:(\d+)W)?(?:(\d+)D)?(?:T(?:(\d+)H)?(?:(\d+)M)?(?:(\d+)S)?)?$/', trim($value), $part)) { $one['lasts'] = (int) ($part[1] ?? 0) * 604800 + (int) ($part[2] ?? 0) * 86400 + (int) ($part[3] ?? 0) * 3600 + (int) ($part[4] ?? 0) * 60 + (int) ($part[5] ?? 0); }
        elseif ($name === 'SUMMARY') { $one['title'] = $value; }
        elseif ($name === 'DESCRIPTION') { $one += ['text' => $value, 'format' => 'plain']; }
        elseif ($name === 'X-ALT-DESC' && str_contains($facts['FMTTYPE'] ?? '', 'html')) { $one['text'] = Xml::inner(Xml::page($value)->query('//body')->item(0)); $one['format'] = 'html'; }
        elseif ($name === 'UID') { $one['id'] = $value; }
        elseif ($name === 'URL') { $one['url'] = $value; }
        elseif ($name === 'CATEGORIES') { $one['tags'] = array_map('trim', explode(',', $value)); }
        elseif ($name === 'CREATED') { $one['published'] = $time([], $value); }
        elseif ($name === 'LOCATION' && trim($value) !== '') { if (preg_match('~^https?://\S+$~', trim($value))) { $values['where'] = 'online'; $values['online'] = trim($value); } else { $values['where'] = 'spot'; $values['spot'] = ['address' => trim($value)] + ($values['spot'] ?? []); } }
        elseif ($name === 'GEO' && preg_match('/^(-?[\d.]+);(-?[\d.]+)$/', trim($value), $part)) { $values['spot'] = ($values['spot'] ?? []) + ['latitude' => (float) $part[1], 'longitude' => (float) $part[2]]; }
        elseif ($name === 'RRULE') { parse_str(strtr(strtoupper($value), ';', '&'), $rule); $repeats = $rules[$rule['FREQ'] ?? ''] ?? null; if ($repeats) { $values['repeats'] = $repeats === 'weekly' && ($rule['INTERVAL'] ?? '1') === '2' ? 'fortnightly' : $repeats; } }
        elseif (($name === 'ATTACH' || $name === 'IMAGE') && str_starts_with($value, 'http')) { if ($name === 'IMAGE' || str_starts_with($facts['FMTTYPE'] ?? '', 'image/')) { $one['cover'] = $value; } }
    }
};

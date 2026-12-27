<?php
namespace Collective;

/**
 * Writes how long something takes, in the way in which it can be read again.
 *
 *     $field = new Field('time', ['type' => 'duration']);
 *     [$field->text(5400), $field->text(65), $field->text(100800)]  →  ['1:30', '0:01:05', '1 day 4:00']
 *     array_map(static fn ($text) => $field->text($field->read($text)), ['90 days', '3 weeks', '1 month', '2 years', '1001 days'])  →  ['90 days', '3 weeks', '1 month', '2 years', '143 weeks']
 */
return function (Field $field, mixed $value): string {
    if (! is_numeric($value)) { return ''; }
    $seconds = (int) $value;
    $says = static fn (int $n, string $one, string $many): string => str_replace(Text::number($n), (string) $n, Text::count($n, $one, $many)); // "1,000" would be read as something else
    if ($seconds >= 86400) {
        foreach ([['year', '1 year', '{n} years'], ['month', '1 month', '{n} months'], ['week', '1 week', '{n} weeks'], ['day', '1 day', '{n} days']] as [$unit, $one, $many]) {
            if ($seconds % Time::unit($unit) === 0) { return $says(intdiv($seconds, Time::unit($unit)), $one, $many); }
        }
    }
    $days = intdiv($seconds, 86400);
    $rest = $seconds % 86400;
    return ($days ? $says($days, '1 day', '{n} days') . ' ' : '') . intdiv($rest, 3600) . sprintf(':%02d', intdiv($rest, 60) % 60) . ($rest % 60 ? sprintf(':%02d', $rest % 60) : '');
};

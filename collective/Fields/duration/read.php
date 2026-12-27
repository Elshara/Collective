<?php
namespace Collective;

/**
 * Reads how long something takes and returns the seconds. A number alone means minutes; months and years are as long as they are on average.
 *
 *     $field = new Field('time', ['type' => 'duration']);
 *     [$field->read('1:30'), $field->read('45 min'), $field->read('2h'), $field->read('1:02:03'), $field->read('')]  →  [5400, 2700, 7200, 3723, null]
 *     [$field->read('90 days'), $field->read('3 Weeks'), $field->read('1 day 4:00'), $field->read('1 h 30'), $field->read('1.5 hours')]  →  [7776000, 1814400, 100800, 5400, 5400]
 *     $field->read('3 months') > $field->read('90 days')  →  true
 *     $field->read('long')  →  throws
 *     $field->read('3 beans')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?int {
    $text = is_scalar($sent) ? mb_strtolower(trim((string) $sent)) : '';
    if ($text === '') { return null; }
    [$seconds, $rest] = [0, $text];
    while (preg_match('/^(\d+(?:[.,]\d+)?)\s*(\p{L}+)\b\.?[\s,]*/u', $rest, $part) && ($unit = Time::unit($part[2]))) { $seconds += (float) strtr($part[1], ',', '.') * $unit; $rest = substr($rest, strlen($part[0])); }
    if (preg_match('/^(\d+):([0-5]?\d)(?::([0-5]?\d))?$/', $rest, $part)) { [$seconds, $rest] = [$seconds + (int) $part[1] * 3600 + (int) $part[2] * 60 + (int) ($part[3] ?? 0), '']; }
    elseif (preg_match('/^\d+$/', $rest)) { [$seconds, $rest] = [$seconds + (int) $rest * 60, '']; }
    if ($rest !== '' || $seconds > 1e11) { throw new Problem(t('Please say how long, such as 1:30, 45 minutes or 3 weeks.'), $field->name); }
    return (int) round($seconds);
};

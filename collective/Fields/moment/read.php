<?php
namespace Collective;

/**
 * Checks a day and a time, in the time zone of the person, and returns the seconds since 1970.
 *
 *     $field = new Field('ends', ['type' => 'moment']);
 *     $field->read('1970-01-02T01:00')  →  90000
 *     $field->read('')  →  null
 *     $field->read('soon-ish')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?int {
    if (is_int($sent)) { return $sent ?: null; }
    $text = is_string($sent) ? trim($sent) : '';
    if ($text === '') { return null; }
    return (ctype_digit($text) && strlen($text) > 8 ? (int) $text : Time::read($text)) ?? throw new Problem(t('Please enter a date and a time.'), $field->name);
};

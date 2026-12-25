<?php
namespace Collective;

/**
 * Checks a day. It is kept as "2026-12-25", so it is the same day everywhere on earth.
 *
 *     $field = new Field('taken', ['type' => 'date']);
 *     $field->read('2026-12-25')  →  '2026-12-25'
 *     $field->read('25.12.2026')  →  '2026-12-25'
 *     $field->read('')  →  null
 *     $field->read('2026-02-30')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return null; }
    if (preg_match('/^(\d{1,2})\.\s?(\d{1,2})\.\s?(\d{4})$/', $text, $part)) { $text = sprintf('%s-%02d-%02d', $part[3], $part[2], $part[1]); }
    $time = preg_match('/^\d{4}-\d\d-\d\d/', $text) ? null : Time::read($text);
    if ($time !== null) { $text = Time::date($time, 'Y-m-d'); }
    if (! preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $text, $part) || ! checkdate((int) $part[2], (int) $part[3], (int) $part[1])) { throw new Problem(t('Please enter a date.'), $field->name); }
    return "$part[1]-$part[2]-$part[3]";
};

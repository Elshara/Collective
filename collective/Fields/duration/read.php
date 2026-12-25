<?php
namespace Collective;

/**
 * Reads how long something takes and returns the seconds.
 *
 *     $field = new Field('time', ['type' => 'duration']);
 *     [$field->read('1:30'), $field->read('45 min'), $field->read('2h'), $field->read('1:02:03'), $field->read('')]  →  [5400, 2700, 7200, 3723, null]
 *     $field->read('long')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?int {
    $text = is_scalar($sent) ? mb_strtolower(trim((string) $sent)) : '';
    if ($text === '') { return null; }
    if (preg_match('/^(\d+):([0-5]?\d)(?::([0-5]?\d))?$/', $text, $part)) { return (int) $part[1] * 3600 + (int) $part[2] * 60 + (int) ($part[3] ?? 0); }
    if (preg_match('/^(?:(\d+)\s*(?:h|hours?|std)\.?)?\s*(?:(\d+)\s*(?:m|min|minutes?)?\.?)?$/', $text, $part) && ($part[1] ?? '') . ($part[2] ?? '') !== '') { return (int) ($part[1] ?? 0) * 3600 + (int) ($part[2] ?? 0) * 60; }
    throw new Problem(t('Please enter hours and minutes, such as 1:30.'), $field->name);
};

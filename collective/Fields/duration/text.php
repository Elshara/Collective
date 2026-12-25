<?php
namespace Collective;

/**
 * Writes how long something takes.
 *
 *     $field = new Field('time', ['type' => 'duration']);
 *     [$field->text(5400), $field->text(65)]  →  ['1:30', '0:01:05']
 */
return function (Field $field, mixed $value): string {
    if (! is_numeric($value)) { return ''; }
    $seconds = (int) $value;
    return intdiv($seconds, 3600) . sprintf(':%02d', intdiv($seconds, 60) % 60) . ($seconds % 60 ? sprintf(':%02d', $seconds % 60) : '');
};

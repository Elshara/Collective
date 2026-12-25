<?php
namespace Collective;

/**
 * Writes the day in words.
 *
 *     (new Field('taken', ['type' => 'date']))->text('2026-12-25')  →  '25 December 2026'
 */
return function (Field $field, mixed $value): string {
    $time = is_string($value) ? strtotime("$value 12:00 UTC") : false;
    if ($time === false) { return ''; }
    return strtr(gmdate(t('j F Y'), $time), [gmdate('F', $time) => t(gmdate('F', $time))]);
};

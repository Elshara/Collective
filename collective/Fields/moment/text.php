<?php
namespace Collective;

/**
 * Writes the day and the time.
 *
 *     (new Field('ends', ['type' => 'moment']))->text(3600)  →  '1970-01-01 01:00'
 */
return function (Field $field, mixed $value): string {
    return $value ? Time::date((int) $value, 'Y-m-d H:i') : '';
};

<?php
namespace Collective;

/**
 * Writes the day and the time.
 *
 *     $field = new Field('ends', ['type' => 'moment']);
 *     [$field->text(3600), $field->text(3601)]  →  ['1970-01-01 01:00', '1970-01-01 01:00:01']
 */
return function (Field $field, mixed $value): string {
    return $value ? Time::date((int) $value, (int) $value % 60 ? 'Y-m-d H:i:s' : 'Y-m-d H:i') : '';
};

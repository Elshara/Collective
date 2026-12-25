<?php
namespace Collective;

/**
 * Days can be compared by their number.
 *
 *     (new Field('taken', ['type' => 'date']))->index('1970-01-02')  →  [['1970-01-02', 86400.0]]
 */
return function (Field $field, mixed $value): array {
    return is_string($value) && ($time = strtotime("$value 00:00 UTC")) !== false ? [[$value, (float) $time]] : [];
};

<?php
namespace Collective;

/**
 * Times are compared by their number.
 *
 *     (new Field('ends', ['type' => 'moment']))->index(3600)  →  [['', 3600.0]]
 */
return function (Field $field, mixed $value): array {
    return $value ? [['', (float) $value]] : [];
};

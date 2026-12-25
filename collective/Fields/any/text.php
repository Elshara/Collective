<?php
namespace Collective;

/**
 * Returns the value as plain text.
 *
 *     (new Field('size', []))->text(5)  →  '5'
 *     (new Field('size', []))->text(null)  →  ''
 */
return function (Field $field, mixed $value): string {
    return is_scalar($value) ? (string) $value : (is_array($value) ? implode(', ', array_filter($value, 'is_scalar')) : '');
};

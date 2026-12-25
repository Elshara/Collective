<?php
namespace Collective;

/**
 * Returns what the value can be filtered and sorted by.
 *
 *     (new Field('city', []))->index('Rome')  →  [['Rome', null]]
 *     (new Field('size', ['type' => 'number']))->index(5)  →  [['5', 5.0]]
 *     (new Field('city', []))->index(['Rome', 'Oslo'])  →  [['Rome', null], ['Oslo', null]]
 */
return function (Field $field, mixed $value): array {
    $rows = [];
    foreach (is_array($value) ? $value : [$value] as $part) {
        if (is_scalar($part) && $part !== '') { $rows[] = [is_bool($part) ? (string) (int) $part : (string) $part, $field->number || is_bool($part) ? (float) $part : null]; }
    }
    return $rows;
};

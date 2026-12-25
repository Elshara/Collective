<?php
namespace Collective;

/**
 * The first number is the beginning, the second one the end.
 *
 *     (new Field('time', ['type' => 'span']))->index(['from' => 90000, 'to' => 93600])  →  [['from', 90000.0], ['to', 93600.0]]
 *     (new Field('time', ['type' => 'span']))->index(['from' => 90000])  →  [['from', 90000.0], ['to', 90000.0]]
 */
return function (Field $field, mixed $value): array {
    return empty($value['from']) ? [] : [['from', (float) $value['from']], ['to', (float) ($value['to'] ?? $value['from'])]];
};

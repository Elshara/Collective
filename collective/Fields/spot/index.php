<?php
namespace Collective;

/**
 * Locations are filtered by their address; their distance is calculated from the columns latitude and longitude.
 *
 *     (new Field('spot', ['type' => 'spot']))->index(['address' => 'Rome'])  →  [['Rome', null]]
 */
return function (Field $field, mixed $value): array {
    return empty($value['address']) ? [] : [[$value['address'], null]];
};

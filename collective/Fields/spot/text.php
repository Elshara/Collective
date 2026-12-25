<?php
namespace Collective;

/**
 * Returns the address, or the place on the map.
 *
 *     (new Field('spot', ['type' => 'spot']))->text(['address' => 'Rome', 'latitude' => 41.9, 'longitude' => 12.5])  →  'Rome'
 */
return function (Field $field, mixed $value): string {
    return is_array($value) ? (string) ($value['address'] ?? (isset($value['latitude']) ? "{$value['latitude']}, {$value['longitude']}" : '')) : '';
};

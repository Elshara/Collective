<?php
namespace Collective;

/**
 * Returns the address, and the place on the map if it is known.
 *
 *     $field = new Field('spot', ['type' => 'spot']);
 *     $field->text(['address' => 'Rome', 'latitude' => 41.9, 'longitude' => 12.5])  →  'Rome (41.9, 12.5)'
 *     [$field->text(['address' => 'Rome']), $field->text(['latitude' => 41.9, 'longitude' => 12.5])]  →  ['Rome', '41.9, 12.5']
 */
return function (Field $field, mixed $value): string {
    if (! is_array($value)) { return ''; }
    $address = (string) ($value['address'] ?? '');
    $spot = isset($value['latitude'], $value['longitude']) ? "{$value['latitude']}, {$value['longitude']}" : '';
    return $address !== '' && $spot !== '' ? "$address ($spot)" : $address . $spot;
};

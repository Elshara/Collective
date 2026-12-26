<?php
namespace Collective;

/**
 * Checks a location.
 *
 *     $field = new Field('spot', ['type' => 'spot']);
 *     $field->read(['address' => ' Rome ', 'latitude' => '41,9', 'longitude' => '12.5'])  →  ['address' => 'Rome', 'latitude' => 41.9, 'longitude' => 12.5]
 *     $field->read('Rome')  →  ['address' => 'Rome']
 *     [$field->read('Rome (41.9, 12.5)'), $field->read('41.9, -12.5')]  →  [['address' => 'Rome', 'latitude' => 41.9, 'longitude' => 12.5], ['latitude' => 41.9, 'longitude' => -12.5]]
 *     $field->read('Main street 5, 12')  →  ['address' => 'Main street 5, 12']
 *     $field->read(['address' => '', 'latitude' => '', 'longitude' => ''])  →  null
 *     $field->read(['address' => 'Rome', 'latitude' => '141', 'longitude' => '12.5'])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_scalar($sent)) {
        $degree = '(-?\d{1,3}(?:\.\d+)?)';
        $sent = preg_match("/^(?:(.*\S)\s*\($degree\s*,\s*$degree\)|$degree\s*,\s*$degree)$/su", trim((string) $sent), $part) ? ['address' => $part[1], 'latitude' => $part[4] ?? $part[2], 'longitude' => $part[5] ?? $part[3]] : ['address' => $sent];
    }
    $value = array_filter(['address' => mb_substr(trim(\Collective_Text::clean(is_scalar($sent['address'] ?? null) ? (string) $sent['address'] : '')), 0, 250)]);
    $number = Fields::get('number')->part('read');
    $latitude = $number(new Field($field->name, ['least' => -90, 'most' => 90]), $sent['latitude'] ?? '');
    $longitude = $number(new Field($field->name, ['least' => -180, 'most' => 180]), $sent['longitude'] ?? '');
    if (($latitude === null) !== ($longitude === null)) { throw new Problem(t('A place on the map needs a latitude and a longitude.'), $field->name); }
    return ($latitude === null ? $value : $value + ['latitude' => (float) $latitude, 'longitude' => (float) $longitude]) ?: null;
};

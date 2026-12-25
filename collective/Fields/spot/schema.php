<?php
namespace Collective;

/**
 * Describes a location for programs.
 *
 *     array_keys((new Field('spot', ['type' => 'spot']))->schema()['properties'])  →  ['address', 'latitude', 'longitude']
 */
return function (Field $field): array {
    return ['type' => 'object', 'title' => (string) $field->title, 'properties' => ['address' => ['type' => 'string'], 'latitude' => ['type' => 'number'], 'longitude' => ['type' => 'number']]];
};

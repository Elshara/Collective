<?php
namespace Collective;

/**
 * Describes an amount for programs.
 *
 *     array_keys((new Field('price', ['type' => 'money']))->schema()['properties'])  →  ['amount', 'currency']
 */
return function (Field $field): array {
    return ['type' => 'object', 'title' => (string) $field->title, 'properties' => ['amount' => ['type' => 'string', 'description' => 'Decimal number, e.g. 12.50']] + ($field->range ? ['to' => ['type' => 'string']] : []) + ['currency' => ['type' => 'string', 'description' => 'ISO 4217 code, or that of a cryptocurrency or of the points of this network']]];
};

<?php
namespace Collective;

/**
 * Writes the names and values in lines.
 *
 *     (new Field('more', ['type' => 'pairs']))->text(['Colour' => 'red', 'Size' => '5'])  →  "Colour: red\nSize: 5"
 */
return function (Field $field, mixed $value): string {
    return is_array($value) ? implode("\n", array_map(static fn ($name, $text) => "$name: $text", array_keys($value), $value)) : '';
};

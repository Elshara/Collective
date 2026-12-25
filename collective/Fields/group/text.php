<?php
namespace Collective;

/**
 * Writes the values, separated by commas.
 *
 *     (new Field('size', ['type' => 'group', 'fields' => ['w' => ['type' => 'number'], 'h' => ['type' => 'number']]]))->text(['w' => 5, 'h' => 6])  →  '5, 6'
 */
return function (Field $field, mixed $value): string {
    $texts = [];
    foreach (Field::list((array) $field->fields) as $name => $part) { if (isset($value[$name])) { $texts[] = $part->text($value[$name]); } }
    return implode(', ', array_filter($texts, static fn ($text) => $text !== ''));
};

<?php
namespace Collective;

/**
 * Returns the fields for the form, as a list.
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     $field->open(['size' => ['title' => 'Size']])  →  [['name' => 'size', 'title' => 'Size']]
 */
return function (Field $field, mixed $value): array {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    $rows = [];
    foreach ((array) $value as $name => $row) {
        if (! is_array($row)) { continue; }
        if (is_string($name)) { $row = ['name' => $name] + $row; }
        $rows[] = $row;
    }
    return $rows;
};

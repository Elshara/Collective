<?php
namespace Collective;

/**
 * Returns the fields for the form. Answers with a key of their own are written as "key = Answer".
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     $field->open([['name' => 'size', 'title' => 'Size', 'type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]])[0]['options']  →  ['s = Small', 'l = Large']
 *     $field->open(['size' => ['title' => 'Size']])  →  [['name' => 'size', 'title' => 'Size']]
 */
return function (Field $field, mixed $value): array {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    $rows = [];
    foreach ((array) $value as $name => $row) {
        if (! is_array($row)) { continue; }
        if (is_string($name)) { $row = ['name' => $name] + $row; }
        if (is_array($row['options'] ?? null) && ! array_is_list($row['options'])) { $row['options'] = array_map(static fn ($key, $title) => "$key = $title", array_keys($row['options']), $row['options']); }
        $rows[] = $row;
    }
    return $rows;
};

<?php
namespace Collective;

/**
 * Shows each field as a row that opens when it is needed. For the question "Only ask if", all fields of the list are
 * suggested.
 *
 *     $html = (string) (new Field('fields', ['type' => 'fields']))->input([['name' => 'offer', 'title' => 'Offer'], ['name' => 'price', 'title' => 'Price', 'type' => 'money']], 'fields');
 *     [str_contains($html, 'name="fields[1][title]"'), str_contains($html, '<option value="Offer">'), str_contains($html, '<textarea name="fields"')]  →  [true, true, false]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $rows = $field->open($value);
    return Fields::get('rows')->part('input')(new Field($field->name, ['among' => array_column($rows, 'title', 'name')] + $field->facts), $rows, $name, $attributes);
};

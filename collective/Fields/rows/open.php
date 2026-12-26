<?php
namespace Collective;

/**
 * Returns the rows behind a value, for the form. Types that keep their rows in another way have a function of their own;
 * close.php does the opposite.
 *
 *     $field = new Field('stops', ['type' => 'rows']);
 *     $field->open([['name' => 'Rome'], 'nonsense'])  →  [['name' => 'Rome']]
 *     [$field->open('[{"name": "Rome"}]'), $field->open(null), $field->open('nonsense')]  →  [[['name' => 'Rome']], [], []]
 */
return function (Field $field, mixed $value): array {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    return array_values(array_filter((array) $value, 'is_array'));
};

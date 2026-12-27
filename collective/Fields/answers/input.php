<?php
namespace Collective;

/**
 * One answer in each line, without the names that they have in the program.
 *
 *     $html = (string) (new Field('options', ['type' => 'answers']))->input(['s' => 'Small', 'l' => 'Large'], 'options');
 *     [str_contains($html, "Small\nLarge"), str_contains($html, 's =')]  →  [true, false]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $titles = is_string($value) ? $value : array_values((new Field('options', ['type' => 'choice', 'options' => $value ?: [], 'literal' => true]))->options());
    return Fields::get('lines')->part('input')($field, $titles, $name, $attributes);
};

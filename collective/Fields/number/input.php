<?php
namespace Collective;

/**
 * A field for a number.
 *
 *     (new Field('seats', ['type' => 'number', 'least' => 1]))->input(5, 'seats')  →  '<input type="number" value="5" min="1" step="any">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::input($attributes, ['type' => 'number', 'value' => is_numeric($value) ? (string) $value : null, 'min' => $field->least, 'max' => $field->most, 'step' => $field->step ?? 'any', 'placeholder' => $field->example]);
};

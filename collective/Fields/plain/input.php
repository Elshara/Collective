<?php
namespace Collective;

/**
 * A text box that grows with its text.
 *
 *     (new Field('note', ['type' => 'plain', 'most' => 99]))->input('A & B', 'note')  →  '<textarea rows="4" maxlength="99" data-does="grow">A &amp; B</textarea>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::textarea($attributes, ['rows' => $field->rows ?? 4, 'maxlength' => $field->most, 'placeholder' => $field->example ? t($field->example) : null, 'data-does' => 'grow'], $field->text($value));
};

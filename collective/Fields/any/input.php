<?php
namespace Collective;

/**
 * A line of text.
 *
 *     (new Field('city', []))->input('Rome', 'city')  →  '<input type="text" value="Rome" maxlength="250">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::input($attributes, ['type' => $field->control ?? 'text', 'value' => $field->text($value), 'maxlength' => $field->most ?? 250, 'placeholder' => $field->example ? t($field->example) : null,
        'inputmode' => $field->keys, 'autocomplete' => $field->fills, 'pattern' => $field->pattern, 'list' => null]);
};

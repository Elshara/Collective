<?php
namespace Collective;

/**
 * A value that is sent along without being shown.
 *
 *     (new Field('id', ['type' => 'hidden']))->input('5', 'id')  →  '<input type="hidden" value="5">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    unset($attributes['required']);
    return Html::input($attributes, ['type' => 'hidden', 'value' => is_scalar($value) ? (string) $value : '']);
};

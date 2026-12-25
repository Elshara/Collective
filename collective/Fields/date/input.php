<?php
namespace Collective;

/**
 * A field for a day.
 *
 *     (new Field('taken', ['type' => 'date']))->input('2026-12-25', 'taken')  →  '<input type="date" value="2026-12-25">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::input($attributes, ['type' => 'date', 'value' => is_string($value) ? $value : null, 'min' => $field->least, 'max' => $field->most]);
};

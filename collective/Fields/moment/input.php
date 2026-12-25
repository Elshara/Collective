<?php
namespace Collective;

/**
 * A field for a day and a time.
 *
 *     (new Field('ends', ['type' => 'moment']))->input(3600, 'ends')  →  '<input type="datetime-local" value="1970-01-01T01:00">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::input($attributes, ['type' => 'datetime-local', 'value' => $value ? Time::field((int) $value) : null]);
};

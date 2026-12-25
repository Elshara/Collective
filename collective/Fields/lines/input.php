<?php
namespace Collective;

/**
 * A text box with one entry in each line.
 *
 *     (new Field('steps', ['type' => 'lines']))->input(['one', 'two'], 'steps')  →  "<textarea rows=\"4\" data-does=\"grow\">one\ntwo</textarea>"
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::textarea($attributes, ['rows' => 4, 'data-does' => 'grow'], implode("\n", array_filter((array) $value, 'is_string')));
};

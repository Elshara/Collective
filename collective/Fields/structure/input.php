<?php
namespace Collective;

/**
 * Shows the value as it is written in a program, for people who know what they are doing.
 *
 *     str_contains((new Field('x', ['type' => 'structure']))->input(['a' => 1], 'x'), '&quot;a&quot;: 1')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::textarea($attributes, ['name' => $name, 'rows' => 6, 'spellcheck' => 'false', 'class' => 'code', 'data-does' => 'grow'], is_string($value) ? $value : $field->text($value));
};

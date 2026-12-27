<?php
namespace Collective;

/**
 * A field for words that are separated by commas.
 *
 *     (new Field('tags', ['type' => 'tags']))->input(['roses', 'winter'], 'tags')  →  '<input type="text" value="roses, winter" maxlength="1000" data-does="tags" data-from="/part/suggest/tags" autocomplete="off">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::input($attributes, ['type' => 'text', 'value' => implode(', ', array_filter((array) $value, 'is_string')), 'maxlength' => 1000, 'data-does' => 'tags', 'data-from' => '/part/suggest/tags', 'autocomplete' => 'off']);
};

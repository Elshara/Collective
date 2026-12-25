<?php
namespace Collective;

/**
 * Shows the result; it cannot be changed by hand.
 *
 *     (new Field('total', ['type' => 'formula', 'formula' => '{a} * 2']))->input(10, 'total')  →  '<output data-does="formula" data-formula="{a} * 2">10</output>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    unset($attributes['required'], $attributes['name']);
    return Html::output($attributes, ['data-does' => 'formula', 'data-formula' => (string) $field->formula], $value === null ? '' : Text::number($value));
};

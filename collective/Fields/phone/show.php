<?php
namespace Collective;

/**
 * Shows a number that can be called with a click.
 *
 *     (new Field('phone', ['type' => 'phone']))->show('+49 (30) 123-4')  →  '<a href="tel:+49301234">+49 (30) 123-4</a>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return is_string($value) ? Html::a(['href' => 'tel:' . preg_replace('/[^\d+]/', '', $value)], $value) : Html::raw('');
};

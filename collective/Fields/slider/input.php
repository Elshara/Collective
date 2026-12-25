<?php
namespace Collective;

/**
 * A slider with its number next to it.
 *
 *     (new Field('heat', ['type' => 'slider', 'most' => 5]))->input(2, 'heat')  →  '<span class="slider" data-does="slider"><input type="range" value="2" min="0" max="5" step="1"><output>2</output></span>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $value = is_numeric($value) ? $value : $field->least;
    return Html::span(['class' => 'slider', 'data-does' => 'slider'], Html::input($attributes, ['type' => 'range', 'value' => $value, 'min' => $field->least, 'max' => $field->most, 'step' => $field->step ?? 1]), Html::output($value));
};

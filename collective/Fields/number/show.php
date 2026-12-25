<?php
namespace Collective;

/**
 * Shows a number with its unit.
 *
 *     (new Field('weight', ['type' => 'number', 'unit' => 'kg']))->show(1250)  →  '1,250 kg'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    return Html::join([is_numeric($value) ? Text::number($value + 0) : '', $field->unit ? t($field->unit) : null], ' ');
};

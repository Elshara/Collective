<?php
namespace Collective;

/**
 * Boxes to tick. See Field/ticks.php.
 *
 *     (new Field('days', ['type' => 'choices', 'options' => ['mo' => 'Monday']]))->input(['mo'], 'days')  →  '<input type="hidden" name="days" value=""><div class="ticks"><label class="tick"><input type="checkbox" name="days[]" value="mo" checked> Monday</label></div>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $chosen = array_map('strval', array_filter((array) $value, 'is_scalar'));
    $options = $field->options();
    foreach ($chosen as $one) { $options += [$one => $one]; }
    return Html::join([Html::input(['type' => 'hidden', 'name' => $name, 'value' => '']), $field->ticks($options, $chosen, $name, true)]);
};

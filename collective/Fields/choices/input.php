<?php
namespace Collective;

/**
 * Boxes to tick.
 *
 *     (new Field('days', ['type' => 'choices', 'options' => ['mo' => 'Monday']]))->input(['mo'], 'days')  →  '<input type="hidden" name="days" value=""><div class="ticks"><label class="tick"><input type="checkbox" name="days[]" value="mo" checked> Monday</label></div>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $chosen = array_map('strval', array_filter((array) $value, 'is_scalar'));
    $options = $field->options();
    foreach ($chosen as $one) { $options += [$one => $one]; }
    return Html::join([Html::input(['type' => 'hidden', 'name' => $name, 'value' => '']), Html::div(['class' => 'ticks'],
        array_map(static fn ($key, $title) => Html::label(['class' => 'tick'], Html::input(['type' => 'checkbox', 'name' => "{$name}[]", 'value' => (string) $key, 'checked' => in_array((string) $key, $chosen, true)]), ' ', $title), array_keys($options), $options))]);
};

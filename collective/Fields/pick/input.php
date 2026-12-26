<?php
namespace Collective;

/**
 * One button to choose for each answer. See Field/ticks.php.
 *
 *     $field = new Field('size', ['type' => 'pick', 'options' => ['s' => 'Small', 'l' => 'Large']]);
 *     $field->input('l', 'size')  →  '<div class="ticks"><label class="tick"><input type="radio" name="size" value="s"> Small</label><label class="tick"><input type="radio" name="size" value="l" checked> Large</label></div>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $options = $field->options();
    $chosen = is_scalar($value) ? (string) $value : '';
    if ($chosen !== '' && ! isset($options[$chosen])) { $options[$chosen] = $chosen; }
    return $field->ticks($options, [$chosen], $name, false, ! empty($attributes['required']));
};

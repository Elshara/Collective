<?php
namespace Collective;

/**
 * One button to choose for each answer.
 *
 *     $field = new Field('size', ['type' => 'pick', 'options' => ['s' => 'Small', 'l' => 'Large']]);
 *     $field->input('l', 'size')  →  '<div class="ticks"><label class="tick"><input type="radio" name="size" value="s"> Small</label><label class="tick"><input type="radio" name="size" value="l" checked> Large</label></div>'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $options = $field->options();
    if (is_scalar($value) && (string) $value !== '' && ! isset($options[$value])) { $options[$value] = $value; }
    return Html::div(['class' => 'ticks'], array_map(static fn ($key, $title) => Html::label(['class' => 'tick'], Html::input(['type' => 'radio', 'name' => $name, 'value' => (string) $key, 'checked' => is_scalar($value) && (string) $value === (string) $key, 'required' => ! empty($attributes['required'])]), ' ', $title), array_keys($options), $options));
};

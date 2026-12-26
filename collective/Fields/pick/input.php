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
    // With explanations or icons, the answers become cards
    [$explains, $icons] = [(array) $field->explains, (array) $field->icons];
    if ($explains || $icons) {
        $cards = array_map(static fn ($key, $title) => Html::label(['class' => 'pick-card'], Html::input(['type' => 'radio', 'name' => $name, 'value' => (string) $key, 'checked' => is_scalar($value) && (string) $value === (string) $key, 'required' => ! empty($attributes['required'])]),
            isset($icons[$key]) ? Icon::show($icons[$key]) : null, Html::span(Html::b($title), isset($explains[$key]) ? Html::small($explains[$key]) : null)), array_keys($options), $options);
        // Only the first ones can be seen at once, if there are many
        $first = (int) $field->first;
        if (! $first || count($cards) <= $first + 1) { return Html::div(['class' => 'pick-cards'], $cards); }
        return Html::join([Html::div(['class' => 'pick-cards'], array_slice($cards, 0, $first)), Html::details(['class' => 'more', 'open' => in_array((string) (is_scalar($value) ? $value : ''), array_map('strval', array_slice(array_keys($options), $first)), true)], Html::summary(t('More of them')), Html::div(['class' => 'pick-cards'], array_slice($cards, $first)))]);
    }
    return Html::div(['class' => 'ticks'], array_map(static fn ($key, $title) => Html::label(['class' => 'tick'], Html::input(['type' => 'radio', 'name' => $name, 'value' => (string) $key, 'checked' => is_scalar($value) && (string) $value === (string) $key, 'required' => ! empty($attributes['required'])]), ' ', $title), array_keys($options), $options));
};

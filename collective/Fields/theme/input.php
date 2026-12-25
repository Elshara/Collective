<?php
namespace Collective;

/**
 * Shows each look with its colours.
 *
 *     str_contains((new Field('theme', ['type' => 'theme']))->input('sky', 'theme'), 'value="sky" checked')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    return Html::div(['class' => 'swatches'], array_map(static function ($id, $title) use ($value, $name) {
        $look = Looks::get((string) $id);
        return Html::label(['class' => 'swatch', 'style' => "--one:$look->accent;--two:$look->accent_dark;--edge:{$look->round}px"], Html::input(['type' => 'radio', 'name' => $name, 'value' => $id, 'checked' => (string) $id === (string) $value]), Html::span(['class' => 'swatch-colours', 'aria-hidden' => 'true'], Html::i(), Html::i()), Html::span($title));
    }, array_keys($field->options()), $field->options()));
};

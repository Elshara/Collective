<?php
namespace Collective;

/**
 * Stars to choose from. They are buttons of which one can be on, so they work with the arrow keys.
 *
 *     substr_count((new Field('stars', ['type' => 'rating']))->input(4, 'stars'), 'type="radio"')  →  5
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $stars = [];
    for ($n = 1; $n <= (int) $field->most; $n++) {
        $stars[] = Html::label(['title' => Text::count($n, 'One star', '{n} stars')], Html::input(['type' => 'radio', 'name' => $name, 'value' => $n, 'checked' => (int) $value === $n, 'required' => $field->required && ! $field->when]), Html::span('★', ['aria-hidden' => 'true']), Html::span(Text::count($n, 'One star', '{n} stars'), ['class' => 'spoken']));
    }
    return Html::div(['class' => 'stars-input'], $stars);
};

<?php
namespace Collective;

/**
 * Shows stars.
 *
 *     (new Field('stars', ['type' => 'rating']))->show(4)  →  '<span class="stars" role="img" aria-label="4 of 5 stars"><span style="width:80%">★★★★★</span></span>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (! $value) { return Html::raw(''); }
    return Html::span(['class' => 'stars', 'role' => 'img', 'aria-label' => t('{n} of {most} stars', ['n' => (string) Text::number(round((float) $value, 1)), 'most' => (int) $field->most])],
        Html::span(str_repeat('★', (int) $field->most), ['style' => 'width:' . round(100 * (float) $value / (int) $field->most) . '%']));
};

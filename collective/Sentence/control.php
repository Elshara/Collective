<?php
namespace Collective;

/**
 * Makes the control that stands in a blank. $form is the ID of the form to which it belongs, which may be somewhere else
 * on the page.
 *
 *     $control = (string) Sentence::control(Sentence::fields('Ran {{how much: km}}')['km'], null, 'said[km]', 'fill-5');
 *     [str_contains($control, 'form="fill-5"'), str_contains($control, 'type="number"'), str_ends_with($control, ' km</span>'), str_contains($control, 'placeholder')]  →  [true, true, true, false]
 */
return function (Field $field, mixed $value, string $name, ?string $form = null, string $problem = ''): Html {
    static $made = [];
    $id = Field::id("$form-$name");
    $made[$id] = ($made[$id] ?? 0) + 1; // the same blank can stand in a sentence twice
    if ($made[$id] > 1) { $id .= "-$made[$id]"; }
    $blank = $field->blank;
    $title = (string) $blank['title'];
    $isLong = $field->type()->is('plain');
    $control = $field->input($value, $name, ['id' => $id, 'name' => $name, 'class' => 'blank', 'form' => $form, 'required' => (bool) $field->required, 'aria-label' => $blank['label'], 'title' => $problem !== '' ? $problem : null, 'aria-invalid' => $problem !== '' ? 'true' : null,
        'placeholder' => $blank['isNamed'] && $title !== $blank['unit'] ? $title : null, 'size' => $isLong || $field->type()->is('number') || $blank['options'] && ! $blank['isOpen'] ? null : max(6, min(28, mb_strlen($blank['isNamed'] ? $title : '') + 2)), 'autocomplete' => 'off']);
    return Html::span(['class' => 'blank-in'], $control, $blank['unit'] !== '' ? " $blank[unit]" : null);
};

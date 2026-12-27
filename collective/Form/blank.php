<?php
namespace Collective;

/**
 * Makes one blank of a sentence from a field: a list to choose from, a word to write, or, where several answers are possible,
 * small ones that can be ticked. It says to those who listen what it asks for.
 *
 *     $html = (string) Form::blank(new Field('sort', ['type' => 'choice', 'title' => 'Order', 'options' => ['a' => 'Newest', 'b' => 'Best'], 'required' => true]), 'b');
 *     [str_contains($html, 'aria-label="Order"'), str_contains($html, '<option value="b" selected>Best')]  →  [true, true]
 *     $html = (string) Form::blank(new Field('does', ['type' => 'choices', 'title' => 'What people can do', 'options' => ['x' => 'comment', 'y' => 'react']]), ['x']);
 *     [substr_count($html, 'type="checkbox"'), str_contains($html, 'role="group"'), substr_count($html, ' checked')]  →  [2, true, 1]
 */
return function (Field $field, mixed $value, string $problem = ''): Html {
    $id = Field::id($field->name);
    $title = t((string) $field->title);
    $told = $problem === '' ? null : "$id-problem";
    if ($field->type()->is('choices')) {
        $has = array_map('strval', (array) $value);
        return Html::span(['class' => 'ticks-in', 'role' => 'group', 'aria-label' => $title, 'id' => $id, 'aria-describedby' => $told], array_map(static fn ($key, $option) => Html::label(['class' => 'tick-in'], Html::input(['type' => 'checkbox', 'name' => "{$field->name}[]", 'value' => (string) $key, 'checked' => in_array((string) $key, $has, true)]), Html::span($option)), array_keys($field->options()), $field->options()));
    }
    $size = $field->type()->can('options') ? null : max(10, min(44, mb_strlen(is_scalar($value) ? (string) $value : '') + 3));
    return Html::span(['class' => 'blank-in'], $field->input($value, $field->name, ['id' => $id, 'name' => $field->name, 'class' => 'blank', 'required' => (bool) $field->required, 'aria-label' => $title, 'placeholder' => $field->example ? t((string) $field->example) : null, 'size' => $size, 'aria-invalid' => $problem !== '' ? 'true' : null, 'aria-describedby' => $told, 'autocomplete' => 'off']));
};

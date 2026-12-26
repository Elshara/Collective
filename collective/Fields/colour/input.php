<?php
namespace Collective;

/**
 * The value can be typed; beside it is a field that shows all colours. No colour at all is also an answer.
 *
 *     str_contains((new Field('main', ['type' => 'colour']))->input('#2f6f4e', 'main'), 'value="#2f6f4e" data-colour')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $isKnown = is_string($value) && preg_match('/^#[0-9a-f]{6}$/iD', $value);
    return Html::span(['class' => 'colour', 'data-does' => 'colour'],
        Html::input($attributes, ['type' => 'text', 'value' => (string) $value, 'pattern' => '#[0-9a-fA-F]{6}', 'maxlength' => 7, 'size' => 9, 'spellcheck' => 'false', 'autocomplete' => 'off', 'placeholder' => $field->example ?? '#2f6f4e', 'title' => t('A sign # and six digits or letters from A to F')]),
        Html::input(['type' => 'color', 'value' => $isKnown ? $value : (preg_match('/^#[0-9a-f]{6}$/iD', (string) $field->example) ? $field->example : '#808080'), 'data-colour' => true, 'data-only' => 'with-script', 'hidden' => true, 'tabindex' => '-1', 'aria-label' => t('Choose a colour'), 'class' => $isKnown ? null : 'is-empty']));
};

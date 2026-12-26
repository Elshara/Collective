<?php
namespace Collective;

/**
 * A line of text.
 *
 *     (new Field('city', []))->input('Rome', 'city')  →  '<input type="text" value="Rome" maxlength="250">'
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    // Words in a field for a page offer the pages of this network
    $isPage = $field->control === 'page';
    return Html::input($attributes, ['type' => $isPage ? 'text' : ($field->control ?? 'text'), 'data-does' => $isPage ? 'page' : null, 'value' => $field->text($value), 'maxlength' => $field->most ?? 250, 'placeholder' => $field->example ? t($field->example) : null,
        'inputmode' => $field->keys, 'autocomplete' => $field->fills, 'pattern' => $field->pattern, 'list' => null]);
};

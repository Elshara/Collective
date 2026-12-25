<?php
namespace Collective;

/**
 * A field that does not show what is in it. If it is left empty, nothing changes.
 *
 *     str_contains((new Field('key', ['type' => 'secret']))->input('sealed…', 'key'), 'sealed')  →  false
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    unset($attributes['required']);
    return Html::input($attributes, ['type' => 'password', 'autocomplete' => 'new-password', 'maxlength' => $field->most, 'placeholder' => $value ? t('Saved. Leave it empty to keep it.') : null]);
};

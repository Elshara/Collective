<?php
namespace Collective;

/**
 * Asks for a key: whoever presses keys together finds them written there, and whoever would rather write writes “Alt+Shift+G”.
 *
 *     $asked = (string) (new Field('keys', ['type' => 'keys']))->input('Alt+Shift+G', 'keys');
 *     [str_contains($asked, 'value="Alt+Shift+G"'), str_contains($asked, 'data-does="keys"')]  →  [true, true]
 */
return fn (Field $field, mixed $value, string $name, array $attributes = []): Html => Html::input($attributes, ['type' => 'text', 'data-does' => 'keys', 'value' => (string) $value, 'maxlength' => $field->most ?? 30, 'autocomplete' => 'off', 'autocapitalize' => 'off', 'spellcheck' => 'false']);

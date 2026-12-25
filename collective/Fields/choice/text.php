<?php
namespace Collective;

/**
 * Returns the titles of what has been chosen.
 *
 *     (new Field('size', ['type' => 'choice', 'options' => ['s' => 'Small', 'l' => 'Large']]))->text('l')  →  'Large'
 *     (new Field('size', ['type' => 'choices', 'options' => ['s' => 'Small', 'l' => 'Large']]))->text(['s', 'l'])  →  'Small, Large'
 */
return function (Field $field, mixed $value): string {
    $options = $field->options();
    return implode(', ', array_map(static fn ($part) => $options[$part] ?? (string) $part, array_filter((array) $value, static fn ($part) => is_scalar($part) && $part !== '')));
};

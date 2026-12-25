<?php
namespace Collective;

/**
 * Describes a number for programs.
 *
 *     (new Field('seats', ['type' => 'number', 'title' => 'Seats', 'least' => 1]))->schema()  →  ['type' => 'number', 'title' => 'Seats', 'minimum' => 1]
 */
return function (Field $field): array {
    return array_filter(['type' => 'number', 'title' => (string) $field->title, 'description' => (string) $field->help, 'minimum' => $field->least, 'maximum' => $field->most], static fn ($value) => $value !== '' && $value !== null);
};

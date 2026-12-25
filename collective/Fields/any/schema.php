<?php
namespace Collective;

/**
 * Describes the value for programs and for the assistant.
 *
 *     (new Field('city', ['title' => 'City', 'most' => 60]))->schema()  →  ['type' => 'string', 'title' => 'City', 'maxLength' => 60]
 */
return function (Field $field): array {
    return array_filter(['type' => $field->number ? 'number' : 'string', 'title' => (string) $field->title, 'description' => (string) $field->help, 'maxLength' => $field->most], static fn ($value) => $value !== '' && $value !== null);
};

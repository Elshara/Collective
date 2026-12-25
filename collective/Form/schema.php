<?php
namespace Collective;

/**
 * Describes fields for programs, as JSON Schema.
 *
 *     Form::schema(Field::list(['town' => ['title' => 'Town', 'required' => true]]))  →  ['properties' => ['town' => ['type' => 'string', 'title' => 'Town']], 'required' => ['town']]
 */
return function (array $fields): array {
    $properties = [];
    foreach ($fields as $name => $field) { if (! $field->computed) { $properties[$name] = $field->schema(); } }
    $required = array_keys(array_filter($fields, static fn ($field) => $field->required && ! $field->when && ! $field->computed));
    return ['properties' => $properties] + ($required ? ['required' => $required] : []);
};

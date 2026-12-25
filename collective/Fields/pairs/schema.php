<?php
namespace Collective;

/**
 * Describes the pairs for programs.
 *
 *     (new Field('more', ['type' => 'pairs', 'title' => 'More']))->schema()['type']  →  'object'
 */
return function (Field $field): array {
    return ['type' => 'object', 'additionalProperties' => ['type' => 'string']] + array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]);
};

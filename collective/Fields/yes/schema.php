<?php
namespace Collective;

/**
 * Describes the value for programs.
 *
 *     (new Field('remote', ['type' => 'yes', 'title' => 'From home']))->schema()  →  ['type' => 'boolean', 'title' => 'From home']
 */
return function (Field $field): array {
    return array_filter(['type' => 'boolean', 'title' => (string) $field->title, 'description' => (string) $field->help]);
};

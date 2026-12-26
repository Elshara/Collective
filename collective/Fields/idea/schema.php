<?php
namespace Collective;

/**
 * Describes the connection for programs.
 *
 *     (new Field('about', ['type' => 'ideas']))->schema()['type']  →  'array'
 */
return function (Field $field): array {
    $about = array_filter(['title' => (string) $field->title, 'description' => trim($field->help . ' Number or address of ' . ($field->kinds ? implode(' or ', (array) $field->kinds) : 'an idea'))]);
    return $field->many ? ['type' => 'array', 'items' => ['type' => 'string']] + $about : ['type' => 'string'] + $about;
};

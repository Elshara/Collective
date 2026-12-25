<?php
namespace Collective;

/**
 * Describes the connection for programs.
 *
 *     (new Field('about', ['type' => 'things']))->schema()['type']  →  'array'
 */
return function (Field $field): array {
    $about = array_filter(['title' => (string) $field->title, 'description' => trim($field->help . ' Number or address of ' . ($field->kinds ? implode(' or ', (array) $field->kinds) : 'a thing'))]);
    return $field->many ? ['type' => 'array', 'items' => ['type' => 'string']] + $about : ['type' => 'string'] + $about;
};

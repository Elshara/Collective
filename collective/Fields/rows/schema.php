<?php
namespace Collective;

/**
 * Describes the rows for programs.
 *
 *     $schema = (new Field('stops', ['type' => 'rows', 'title' => 'Stops', 'fields' => ['name' => ['title' => 'Name']]]))->schema();
 *     [$schema['title'], $schema['type'], $schema['items']['type']]  →  ['Stops', 'array', 'object']
 */
return function (Field $field): array {
    return array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]) + ['type' => 'array', 'items' => ['type' => 'object'] + Form::schema($field->fields())];
};

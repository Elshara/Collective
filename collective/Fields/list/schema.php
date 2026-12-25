<?php
namespace Collective;

/**
 * Describes the list for programs.
 *
 *     (new Field('stops', ['type' => 'list', 'fields' => ['town' => []]]))->schema()['items']['type']  →  'object'
 */
return function (Field $field): array {
    return array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]) + ['type' => 'array', 'items' => ['type' => 'object'] + Form::schema(Field::list((array) $field->fields))];
};

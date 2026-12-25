<?php
namespace Collective;

/**
 * Describes the group for programs.
 *
 *     (new Field('size', ['type' => 'group', 'fields' => ['w' => ['type' => 'number', 'title' => 'Width']]]))->schema()['properties']['w']  →  ['type' => 'number', 'title' => 'Width']
 */
return function (Field $field): array {
    return array_filter(['title' => (string) $field->title, 'description' => (string) $field->help]) + ['type' => 'object'] + Form::schema(Field::list((array) $field->fields));
};

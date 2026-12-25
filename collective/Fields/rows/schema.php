<?php
namespace Collective;

/**
 * Describes the rows for programs.
 *
 *     (new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name']]]))->schema()['type']  →  'array'
 */
return function (Field $field): array {
    return ['type' => 'array', 'items' => Form::schema($field->fields())];
};

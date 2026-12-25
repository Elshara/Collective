<?php
namespace Collective;

/**
 * Returns the fields that each row has.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name'], 'at' => ['title' => 'Time']]]);
 *     array_keys($field->fields())  →  ['name', 'at']
 */
return function (Field $field, ?array $row = null): array {
    return Field::list(Field::merge([], (array) $field->fields));
};

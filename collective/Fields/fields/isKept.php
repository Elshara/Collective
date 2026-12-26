<?php
namespace Collective;

/**
 * A field that comes with the program is left out, not removed, so that it can come back.
 *
 *     $field = new Field('fields', ['type' => 'fields']);
 *     [$field->isKept(['title' => 'Title', 'base' => true]), $field->isKept(['title' => 'Minutes'])]  →  [true, false]
 */
return function (Field $field, array $row): bool {
    return ! empty($row['base']);
};

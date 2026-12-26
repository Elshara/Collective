<?php
namespace Collective;

/**
 * Returns the value that is kept for rows that have been checked.
 *
 *     (new Field('stops', ['type' => 'rows']))->close([['name' => 'Rome']])  →  [['name' => 'Rome']]
 */
return function (Field $field, array $rows): array {
    return $rows;
};

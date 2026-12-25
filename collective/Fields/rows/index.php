<?php
namespace Collective;

/**
 * Rows are not used for filtering, only for searching.
 *
 *     (new Field('stops', ['type' => 'rows']))->index([['name' => 'Rome']])  →  []
 */
return function (Field $field, mixed $value): array {
    return [];
};

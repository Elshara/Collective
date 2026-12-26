<?php
namespace Collective;

/**
 * Returns after how many rows a new one belongs: at the end.
 *
 *     (new Field('stops', ['type' => 'rows']))->room([['name' => 'Rome'], ['name' => 'Oslo']])  →  2
 */
return function (Field $field, array $rows): int {
    return count($rows);
};

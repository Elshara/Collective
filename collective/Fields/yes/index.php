<?php
namespace Collective;

/**
 * Returns 1 for yes and 0 for no.
 *
 *     (new Field('remote', ['type' => 'yes']))->index(1)  →  [['1', 1.0]]
 *     (new Field('remote', ['type' => 'yes']))->index(false)  →  [['0', 0.0]]
 */
return function (Field $field, mixed $value): array {
    return $value ? [['1', 1.0]] : [['0', 0.0]];
};

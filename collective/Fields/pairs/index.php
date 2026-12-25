<?php
namespace Collective;

/**
 * Pairs are searched, but not filtered by.
 *
 *     (new Field('more', ['type' => 'pairs']))->index(['Colour' => 'red'])  →  []
 */
return function (Field $field, mixed $value): array {
    return [];
};

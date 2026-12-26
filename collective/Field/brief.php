<?php
namespace Collective;

/**
 * Returns the names of the fields that lists show besides the title: those with the fact "brief".
 *
 *     [Field::brief('step'), Field::brief('product'), Field::brief('post')]  →  [['helpers', 'ends'], ['deal', 'price', 'spot'], ['spot']]
 */
return function (string $kind): array {
    return array_keys(array_filter(Field::all($kind), static fn ($field) => (bool) $field->brief));
};

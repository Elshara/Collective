<?php
namespace Collective;

/**
 * Returns the currencies.
 *
 *     (new Field('currency', ['type' => 'currency']))->options()['EUR']  →  'EUR – Euro'
 */
return function (Field $field): array {
    $list = Money::currencies();
    return array_combine(array_keys($list), array_map(static fn ($code, $name) => "$code – " . t($name), array_keys($list), $list));
};

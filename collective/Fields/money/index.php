<?php
namespace Collective;

/**
 * Amounts are compared in the usual currency of the network, as far as the rates are known.
 *
 *     (new Field('price', ['type' => 'money']))->index(['amount' => '12.50', 'currency' => 'USD'])  →  [['USD', 12.5]]
 */
return function (Field $field, mixed $value): array {
    return isset($value['amount']) ? [[$value['currency'], (float) Money::convert($value['amount'], $value['currency'], Money::usual())]] : [];
};

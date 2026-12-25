<?php
namespace Collective;

/**
 * Writes an amount with its currency.
 *
 *     (new Field('price', ['type' => 'money']))->text(['amount' => '1234.50', 'currency' => 'EUR'])  →  '€1,234.50'
 *     (new Field('pay', ['type' => 'money']))->text(['amount' => '10.00', 'to' => '20.00', 'currency' => 'USD'])  →  '$10 – $20'
 *     (new Field('price', ['type' => 'money']))->text(['amount' => '0.00', 'currency' => 'EUR'])  →  'Free'
 */
return function (Field $field, mixed $value): string {
    if (! is_array($value) || ! isset($value['amount'])) { return ''; }
    if ((float) $value['amount'] === 0.0 && empty($value['to'])) { return t('Free'); }
    return Money::text($value['amount'], $value['currency']) . (empty($value['to']) ? '' : ' – ' . Money::text($value['to'], $value['currency']));
};

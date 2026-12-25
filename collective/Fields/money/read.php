<?php
namespace Collective;

/**
 * Checks an amount. It is kept as text, because computers cannot calculate exactly with fractions.
 *
 *     $field = new Field('price', ['type' => 'money']);
 *     $field->read(['amount' => '1.234,5', 'currency' => 'EUR'])  →  ['amount' => '1234.50', 'currency' => 'EUR']
 *     $field->read('12.5 USD')  →  ['amount' => '12.50', 'currency' => 'USD']
 *     $field->read('€ 9')  →  ['amount' => '9.00', 'currency' => 'EUR']
 *     $field->read(['amount' => '0.00012', 'currency' => 'BTC'])  →  ['amount' => '0.00012000', 'currency' => 'BTC']
 *     $field->read(['amount' => '', 'currency' => 'EUR'])  →  null
 *     $field->read(['amount' => '-5', 'currency' => 'EUR'])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_scalar($sent)) { $sent = Money::parse((string) $sent) ?? ['amount' => (string) $sent]; }
    if (! is_array($sent) || trim((string) ($sent['amount'] ?? '')) === '') { return null; }
    $currency = strtoupper(is_string($sent['currency'] ?? null) ? trim($sent['currency']) : '') ?: ($field->currency ?? Money::usual());
    if (! isset(Money::currencies($currency)[$currency]) || ! preg_match('/^[A-Z][A-Z0-9]{1,9}$/D', $currency)) { throw new Problem(t('There is no such currency.'), $field->name); }
    $amounts = [];
    foreach (['amount', 'to'] as $part) {
        if (trim((string) ($sent[$part] ?? '')) === '') { continue; }
        $number = (Fields::get('number')->part('read'))(new Field($field->name, ['least' => $field->least ?? 0, 'most' => $field->most]), (string) $sent[$part]);
        $amounts[$part] = Money::exact((string) (is_float($number) ? rtrim(sprintf('%.10F', $number), '0') : $number), $currency);
    }
    if (! isset($amounts['amount'])) { return null; }
    return ['amount' => $amounts['amount']] + ($field->range && isset($amounts['to']) && (float) $amounts['to'] > (float) $amounts['amount'] ? ['to' => $amounts['to']] : []) + ['currency' => $currency];
};

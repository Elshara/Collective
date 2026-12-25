<?php
namespace Collective;

/**
 * Writes an amount with as many digits as the currency has. Whatever is beyond them is rounded.
 *
 *     [Money::exact('12.5', 'EUR'), Money::exact('12.345', 'EUR'), Money::exact('1000', 'JPY'), Money::exact('-0.005', 'EUR')]  →  ['12.50', '12.35', '1000', '-0.01']
 *     Money::exact('99999999999999.99', 'EUR')  →  '99999999999999.99'
 */
return function (string $amount, string $currency): string {
    $decimals = Money::decimals($currency);
    $isNegative = str_starts_with($amount, '-');
    [$whole, $rest] = explode('.', ltrim($amount, '+-') . '.') + ['0', ''];
    $digits = str_pad($rest, $decimals + 1, '0');
    $units = ltrim($whole . substr($digits, 0, $decimals), '0');
    $units = $units === '' ? '0' : $units;
    if ((int) $digits[$decimals] >= 5) { $units = Money::plus($units, '1'); }
    $units = str_pad($units, $decimals + 1, '0', STR_PAD_LEFT);
    $text = $decimals ? substr($units, 0, -$decimals) . '.' . substr($units, -$decimals) : $units;
    return ($isNegative && trim($text, '0.') !== '' ? '-' : '') . $text;
};

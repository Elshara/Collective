<?php
namespace Collective;

/**
 * Writes an amount for people.
 *
 *     Money::text('1234.50', 'EUR')  →  '€1,234.50'
 *     Money::text('5.00', 'USD')  →  '$5'
 *     Money::text('0.00012000', 'BTC')  →  '0.00012 BTC'
 *     Money::text('20', 'PTS')  →  '20 Points'
 */
return function (string $amount, string $currency): string {
    static $all = null;
    $all ??= require ROOT . '/Money/list/currencies.php';
    $sign = str_starts_with($amount, '-') ? '−' : '';
    $amount = ltrim($amount, '-');
    $decimals = Money::decimals($currency);
    if ($decimals && trim(strrchr($amount, '.') ?: '', '.0') === '') { $decimals = 0; }
    elseif ($decimals > 2) { $decimals = max(2, strlen(rtrim(substr((string) strrchr($amount, '.'), 1), '0'))); }
    $number = Text::number((float) $amount, $decimals);
    $symbol = $all[$currency][1] ?? '';
    return $sign . ($symbol !== '' ? $symbol . $number : "$number " . (isset($all[$currency]) ? $currency : Money::currencies()[$currency] ?? $currency));
};

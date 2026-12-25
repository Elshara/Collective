<?php
namespace Collective;

/**
 * Converts an amount into another currency, with the rates that the owner has entered or that have been fetched. If there
 * is no rate, the amount stays the same.
 *
 *     Setting::set('rates', ['USD' => 1, 'EUR' => 0.8, 'PTS' => 100]);
 *     [Money::convert('10.00', 'EUR', 'USD'), Money::convert('2.00', 'USD', 'PTS'), Money::convert('5.00', 'USD', 'USD')]  →  ['12.50', '200', '5.00']
 *     Setting::set('rates', null);
 */
return function (string $amount, string $from, string $to): string {
    if ($from === $to) { return $amount; }
    $rates = (array) Setting::get('rates', []);
    if (empty($rates[$from]) || empty($rates[$to])) { return $amount; }
    return Money::exact(sprintf('%.12F', (float) $amount / (float) $rates[$from] * (float) $rates[$to]), $to);
};

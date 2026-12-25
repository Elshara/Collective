<?php
namespace Collective;

/**
 * Finds the amount and the currency in a text, or returns null.
 *
 *     Money::parse('12,50 €')  →  ['amount' => '12,50', 'currency' => 'EUR']
 *     Money::parse('USD 5')  →  ['amount' => '5', 'currency' => 'USD']
 *     Money::parse('a lot')  →  null
 */
return function (string $text): ?array {
    if (! preg_match('/^\s*([^\d\s.,+-]*)\s*([+-]?[\d.,\' ]*\d[\d.,]*)\s*([^\d\s]*)\s*$/u', $text, $part)) { return null; }
    $code = strtoupper($part[1] !== '' ? $part[1] : $part[3]);
    if ($code === '') { return ['amount' => $part[2]]; }
    foreach (require ROOT . '/Money/list/currencies.php' as $id => $of) { if ($id === $code || $of[1] === $code) { return ['amount' => trim($part[2]), 'currency' => $id]; } }
    return ['amount' => trim($part[2]), 'currency' => $code];
};

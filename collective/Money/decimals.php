<?php
namespace Collective;

/**
 * Returns how many digits a currency has after the point.
 *
 *     [Money::decimals('EUR'), Money::decimals('JPY'), Money::decimals('BTC'), Money::decimals('PTS')]  →  [2, 0, 8, 0]
 */
return function (string $currency): int {
    static $all = null;
    $all ??= require ROOT . '/Money/list/currencies.php';
    return $all[$currency][2] ?? 0;
};

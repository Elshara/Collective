<?php
namespace Collective;

/**
 * Returns the currencies that people can choose: code => name. The owner decides which ones; one that is in use is added.
 *
 *     isset(Money::currencies()['EUR'])  →  true
 *     isset(Money::currencies()['XYZ'])  →  false
 */
return function (string $used = ''): array {
    static $all = null;
    $all ??= require ROOT . '/Money/list/currencies.php';
    $chosen = (array) Setting::get('currencies', []);
    $own = ['PTS' => t((string) Setting::get('points'))];
    if (! $chosen) { return array_map(static fn ($of) => $of[0], $all) + $own; }
    $list = [];
    foreach (array_merge($chosen, [Money::usual()], isset($all[$used]) ? [$used] : []) as $code) { if (isset($all[$code])) { $list[$code] = $all[$code][0]; } }
    return $list + $own;
};

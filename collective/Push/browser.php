<?php
namespace Collective;

/**
 * Says in a few words which browser and system somebody uses, so that people recognise their devices.
 *
 *     Push::browser('Mozilla/5.0 (Linux; Android 14) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Mobile Safari/537.36')  →  'Chrome, Android'
 *     Push::browser('Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1')  →  'Safari, iPhone'
 *     Push::browser('Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:132.0) Gecko/20100101 Firefox/132.0')  →  'Firefox, Windows'
 */
return function (string $agent): string {
    $find = static function (array $signs) use ($agent): string { foreach ($signs as $sign => $name) { if (str_contains($agent, $sign)) { return $name; } } return ''; };
    $browser = $find(['Edg' => 'Edge', 'OPR/' => 'Opera', 'Vivaldi' => 'Vivaldi', 'SamsungBrowser' => 'Samsung Internet', 'DuckDuckGo' => 'DuckDuckGo', 'Firefox' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome' => 'Chrome', 'Safari' => 'Safari']);
    $system = $find(['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'CrOS' => 'ChromeOS', 'Windows' => 'Windows', 'Mac OS X' => 'Mac', 'Linux' => 'Linux']);
    return implode(', ', array_filter([$browser, $system])) ?: t('Another device');
};

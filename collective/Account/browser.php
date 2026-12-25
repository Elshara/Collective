<?php
namespace Collective;

/**
 * Says in words which browser somebody uses.
 *
 *     Account::browser('Mozilla/5.0 (Windows NT 10.0; Win64; x64; rv:120.0) Gecko/20100101 Firefox/120.0')  →  'Firefox on Windows'
 *     Account::browser('Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1')  →  'Safari on iPhone'
 *     Account::browser('')  →  'Another browser'
 */
return function (string $text): string {
    $name = $system = '';
    foreach (['Edg' => 'Edge', 'OPR/' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox/' => 'Firefox', 'FxiOS' => 'Firefox', 'CriOS' => 'Chrome', 'Chrome/' => 'Chrome', 'Safari/' => 'Safari'] as $mark => $title) { if (str_contains($text, $mark)) { $name = $title; break; } }
    foreach (['iPhone' => 'iPhone', 'iPad' => 'iPad', 'Android' => 'Android', 'Windows' => 'Windows', 'Mac OS' => 'Mac', 'CrOS' => 'Chromebook', 'Linux' => 'Linux'] as $mark => $title) { if (str_contains($text, $mark)) { $system = $title; break; } }
    if ($name === '') { return t('Another browser'); }
    return $system === '' ? $name : t('{browser} on {system}', ['browser' => $name, 'system' => $system]);
};

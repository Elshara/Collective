<?php
namespace Collective;

return ['title' => 'PHP', 'icon' => 'server', 'group' => 'host', 'order' => 1, 'before' => true, 'do' => static function (): array {
    $ends = ['8.1' => '2025-12-31', '8.2' => '2026-12-31', '8.3' => '2027-12-31', '8.4' => '2028-12-31', '8.5' => '2029-12-31'];
    $version = PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION;
    $end = strtotime(($ends[$version] ?? '2999-12-31') . ' 23:59:59 UTC');
    return $end < time() ? ['warn', t('PHP {version} works, but has had no security updates since {date}.', ['version' => $version, 'date' => Time::date($end, t('F Y'))]), Host::says('version')] : ['good', t('Version {version}', ['version' => PHP_VERSION])];
}];

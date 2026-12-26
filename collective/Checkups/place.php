<?php
namespace Collective;

return ['title' => 'Place for the data', 'icon' => 'database', 'group' => 'host', 'order' => 2, 'before' => true, 'isNeeded' => true, 'do' => static function (): ?array {
    // Later, the check “Data” looks at the place that has been chosen
    if (Config::installed()) { return null; }
    [$file, $base] = [Databases::get('file')->works(), Databases::get('mysql')->works()];
    if ($file !== '' && $base !== '') { return ['bad', t('There is no place for the data yet.'), $file]; }
    if ($file !== '') { return ['good', t('The data goes into a database of the host.') . ' ' . $file, '']; }
    return ['good', $base === '' ? t('The data can be in a file on this server or in a database.') : t('The data can be in a file on this server.')];
}];

<?php
namespace Collective;

return ['title' => 'Data', 'icon' => 'database', 'order' => 10, 'do' => static function (): array {
    $here = Database::here();
    $size = Database::size();
    if ($here->name === 'file') {
        if (($problem = $here->works()) !== '') { return ['bad', $problem, Host::says('base')]; }
        if ($size > 2 * 1073741824) { return ['warn', t('The data is in a file, which has grown to {size}. A database of the host would be faster now.', ['size' => File::size($size)]), Host::says('base')]; }
        return ['good', t('The data is in a file on this server ({size}).', ['size' => File::size($size)])];
    }
    $version = (string) Db::value('SELECT VERSION()');
    return ['good', t('{name} {version} ({size})', ['name' => stripos($version, 'mariadb') !== false ? 'MariaDB' : 'MySQL', 'version' => preg_match('/(\d+\.\d+\.\d+)(?=-mariadb)|^\d+\.\d+(?:\.\d+)?/i', $version, $match) ? $match[0] : $version, 'size' => File::size($size)])];
}];

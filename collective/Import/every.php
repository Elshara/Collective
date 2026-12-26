<?php
namespace Collective;

/**
 * Returns after how many seconds an address is asked again for new entries; 0: never.
 *
 *     [Import::every('hour'), Import::every('day'), Import::every('')]  →  [3600, 86400, 0]
 */
return static function (string $every): int {
    return ['hour' => 3600, 'day' => 86400, 'week' => 604800][$every] ?? 0;
};

<?php
namespace Collective;

/**
 * Returns after how many seconds a piece of work is done anew; 0: never.
 *
 *     [Work::every('hour'), Work::every('day'), Work::every('')]  →  [3600, 86400, 0]
 */
return static function (string $every): int {
    return ['hour' => 3600, 'day' => 86400, 'week' => 604800, 'month' => 2592000][$every] ?? 0;
};

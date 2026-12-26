<?php
namespace Collective;

/**
 * Opens what a visitor has begun, as sealed by Action/begin.php: ['action' => …, 'ideas' => […], 'values' => […]], or null
 * if it is too old or not from here.
 *
 *     $sealed = Secret::seal(json_encode(['action' => 'like', 'ideas' => [5], 'values' => [], 'time' => time()]));
 *     Action::begun($sealed)['ideas']  →  [5]
 *     [Action::begun('nonsense'), Action::begun(null), Action::begun(Secret::seal('{"action":"like","time":5}'))]  →  [null, null, null]
 */
return function (mixed $sealed): ?array {
    $begun = is_string($sealed) && $sealed !== '' ? json_decode((string) Secret::open($sealed), true) : null;
    return is_array($begun) && Actions::exists((string) ($begun['action'] ?? '')) && ($begun['time'] ?? 0) > time() - 2 * 86400 ? $begun : null;
};

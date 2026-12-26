<?php
namespace Collective;

/**
 * Returns the answers that the host hands over in variables of the environment, for networks that are set up without
 * anybody watching: COLLECTIVE_NAME, COLLECTIVE_OWNER, COLLECTIVE_EMAIL, COLLECTIVE_PASSWORD, and so on, one for each field.
 *
 *     Install::given(['COLLECTIVE_NAME' => 'Gardeners', 'COLLECTIVE_TIME_ZONE' => 'Europe/Rome', 'COLLECTIVE_FILES' => '/x'])  →  ['name' => 'Gardeners', 'time_zone' => 'Europe/Rome']
 */
return function (?array $environment = null): array {
    $environment ??= getenv();
    $given = [];
    foreach (array_merge(array_keys(Install::fields()), ['url']) as $name) {
        $value = (string) ($environment['COLLECTIVE_' . strtoupper($name)] ?? '');
        if ($value !== '') { $given[$name] = $value; }
    }
    return $given;
};

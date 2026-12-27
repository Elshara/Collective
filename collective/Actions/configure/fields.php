<?php
namespace Collective;

/**
 * Returns the settings on the page that is open, or only the one that somebody has asked for.
 *
 *     isset((Actions::get('configure')->part('fields'))([], ['page' => 'money'])['currency'])  →  true
 *     array_keys((Actions::get('configure')->part('fields'))([], ['only' => 'joining']))  →  ['joining']
 */
return function (array $ideas, array $values): array {
    if (is_string($values['only'] ?? null) && $values['only'] !== '') { return array_intersect_key(Setting::fields('all'), [$values['only'] => 1]); }
    return Setting::fields(is_string($values['page'] ?? null) ? $values['page'] : 'network');
};

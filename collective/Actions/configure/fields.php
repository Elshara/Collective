<?php
namespace Collective;

/**
 * Returns the settings on the page that is open.
 *
 *     isset((Actions::get('configure')->part('fields'))([], ['page' => 'money'])['currency'])  →  true
 */
return function (array $things, array $values): array {
    return Setting::fields(is_string($values['page'] ?? null) ? $values['page'] : 'network');
};

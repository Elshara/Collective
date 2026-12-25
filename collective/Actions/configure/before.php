<?php
namespace Collective;

/**
 * Returns the settings as they are.
 *
 *     (Actions::get('configure')->part('before'))([], ['page' => 'money'])['currency']  →  'USD'
 */
return function (array $things, array $values = []): array {
    $now = [];
    foreach (Setting::fields(is_string($values['page'] ?? null) ? $values['page'] : 'network') as $name => $field) { $now[$name] = Setting::get($name); }
    return $now;
};

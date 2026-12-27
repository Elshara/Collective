<?php
namespace Collective;

/**
 * Returns the settings as they are.
 *
 *     (Actions::get('configure')->part('before'))([], ['page' => 'money'])['currency']  →  'USD'
 */
return function (array $ideas, array $values = []): array {
    $now = [];
    foreach (Setting::fields(empty($values['only']) ? (is_string($values['page'] ?? null) ? $values['page'] : 'network') : 'all') as $name => $field) { $now[$name] = Setting::get($name); }
    return $now;
};

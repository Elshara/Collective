<?php
namespace Collective;

/**
 * Returns a field as text, without spaces around it. Lists count as empty.
 *
 *     $_GET = ['q' => ' roses ', 'list' => ['x']]; $_POST = [];
 *     Input::text('q')  →  'roses'
 *     Input::text('list')  →  ''
 *     Input::text('missing', 'none')  →  'none'
 */
return function (string $name, string $default = ''): string {
    $value = Input::all()[$name] ?? null;
    return is_string($value) || is_int($value) ? trim((string) $value) : $default;
};

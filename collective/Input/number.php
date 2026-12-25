<?php
namespace Collective;

/**
 * Returns a field as a whole number within limits.
 *
 *     $_GET = ['page' => '3', 'size' => 'many']; $_POST = [];
 *     Input::number('page')  →  3
 *     Input::number('size', 20)  →  20
 *     Input::number('page', 1, 1, 2)  →  2
 */
return function (string $name, int $default = 0, int $least = 0, int $most = PHP_INT_MAX): int {
    $value = Input::text($name);
    return preg_match('/^-?\d{1,18}$/D', $value) ? max($least, min($most, (int) $value)) : $default;
};

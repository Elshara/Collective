<?php
namespace Collective;

/**
 * Returns a field with several values as a list of texts. A single value counts as a list of one.
 *
 *     $_GET = ['ids' => ['1', '2', ['x']], 'one' => '7']; $_POST = [];
 *     Input::list('ids')  →  ['1', '2']
 *     Input::list('one')  →  ['7']
 *     Input::list('missing')  →  []
 */
return function (string $name): array {
    $value = Input::all()[$name] ?? [];
    return array_values(array_filter(is_array($value) ? $value : [$value], static fn ($item) => is_string($item) && $item !== ''));
};

<?php
namespace Collective;

/**
 * Returns whether all conditions are met. The function $value returns what a field contains.
 *
 *     $value = fn ($name) => ['price' => 5, 'tags' => ['roses', 'red']][$name] ?? null;
 *     Condition::all([['price', 'less', 10], ['tags', 'is', 'roses']], $value)  →  true
 *     Condition::all([['price', 'less', 10], ['tags', 'is', 'blue']], $value)  →  false
 *     Condition::all([['any', [['price', 'more', 10], ['tags', 'is', 'red']]]], $value)  →  true
 *     Condition::all([['not', [['price', 'more', 3]]]], $value)  →  false
 *     Condition::all([], $value)  →  true
 */
return function (array $conditions, callable $value): bool {
    foreach ($conditions as $condition) { if (! Condition::meets($condition, $value)) { return false; } }
    return true;
};

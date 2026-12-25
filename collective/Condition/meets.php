<?php
namespace Collective;

/**
 * Returns whether one condition is met.
 *
 *     Condition::meets(['size', 'is', 'L'], fn ($name) => 'l')  →  true
 *     Condition::meets(['size', 'isnt', 'L'], fn ($name) => 'l')  →  false
 *     Condition::meets(['size', 'strange', 'L'], fn ($name) => 'l')  →  false
 */
return function (array $condition, callable $value): bool {
    [$field, $name, $wants] = array_values($condition) + ['', '', null];
    if ($field === 'any') { foreach ((array) $name as $one) { if (Condition::meets($one, $value)) { return true; } } return ! $name; }
    if ($field === 'all') { return Condition::all((array) $name, $value); }
    if ($field === 'not') { return ! Condition::all((array) $name, $value); }
    $word = Conditions::find((string) $name);
    if (! $word) { return false; }
    if ($word->not) { return ! Condition::meets([$field, $word->not, $wants], $value); }
    $has = $value($field);
    if (is_array($has) && isset($has['amount'])) { $has = $has['amount']; }
    if (is_array($has) && isset($has['from'])) { $has = $has['from']; }
    // A field with several values meets a condition if one of them does
    $parts = is_array($has) && ! $word->whole ? ($has ?: [null]) : [$has];
    foreach ($parts as $part) { if ($word->fits($part, $wants)) { return true; } }
    return false;
};

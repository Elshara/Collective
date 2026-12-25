<?php
namespace Collective;

/**
 * Compares two copies of a thing. Returns what the changed values were, and what they are now.
 *
 *     Thing::diff(['title' => 'A', 'text' => 'x'], ['title' => 'B', 'text' => 'x', 'colour' => 'red'])  →  [['title' => 'A', 'colour' => null], ['title' => 'B', 'colour' => 'red']]
 *     Thing::diff(['title' => 'A'], ['title' => 'A'])  →  [[], []]
 */
return function (array $was, array $is): array {
    $old = $new = [];
    foreach ($was + $is as $name => $ignored) {
        if (($was[$name] ?? null) !== ($is[$name] ?? null)) { $old[$name] = $was[$name] ?? null; $new[$name] = $is[$name] ?? null; }
    }
    return [$old, $new];
};

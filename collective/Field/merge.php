<?php
namespace Collective;

/**
 * Adds fields to others. A field with the same name changes what it says about itself; null removes it. Fields can also
 * come as a list, as the builder on the screen makes it.
 *
 *     Field::merge(['title' => ['most' => 9, 'title' => 'Title'], 'text' => []], ['title' => ['title' => 'Name'], 'text' => null])  →  ['title' => ['title' => 'Name', 'most' => 9]]
 *     Field::merge([], [['name' => 'size', 'type' => 'number']])  →  ['size' => ['name' => 'size', 'type' => 'number', 'order' => 100]]
 */
return function (array $fields, array $others): array {
    $place = 100;
    foreach ($others as $name => $facts) {
        if (is_int($name)) {
            if (! is_array($facts) || ($name = (string) ($facts['name'] ?? '')) === '') { continue; }
            $facts += ['order' => $place++];
        }
        if ($facts === null) { unset($fields[$name]); }
        else { $fields[$name] = $facts + ($fields[$name] ?? []); }
    }
    return $fields;
};

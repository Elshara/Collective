<?php
namespace Collective;

/**
 * Makes fields of facts, in their order.
 *
 *     array_keys(Field::list(['b' => ['order' => 2], 'a' => ['order' => 1], 'c' => []]))  →  ['a', 'b', 'c']
 */
return function (array $facts): array {
    $fields = [];
    $place = 100;
    $order = [];
    foreach ($facts as $name => $of) {
        if (is_int($name)) { $name = (string) ($of['name'] ?? "field$name"); }
        $fields[$name] = new Field($name, (array) $of);
        $order[$name] = [(float) ($of['order'] ?? $place), $place++];
    }
    uksort($fields, static fn ($a, $b) => $order[$a] <=> $order[$b]);
    return $fields;
};

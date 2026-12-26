<?php
namespace Collective;

/**
 * Makes rows of the weights, which are kept as name => weight.
 *
 *     (new Field('weights', ['type' => 'weights']))->open(['replies' => 2, 'views' => 0.5])  →  [['what' => 'replies', 'weight' => 2], ['what' => 'views', 'weight' => 0.5]]
 *     (new Field('weights', ['type' => 'weights']))->open([['what' => 'views', 'weight' => '3']])  →  [['what' => 'views', 'weight' => '3']]
 */
return function (Field $field, mixed $value): array {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    $rows = [];
    foreach ((array) $value as $what => $weight) { $rows[] = is_array($weight) ? $weight : ['what' => $what, 'weight' => $weight]; }
    return $rows;
};

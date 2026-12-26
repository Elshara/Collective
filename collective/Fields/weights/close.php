<?php
namespace Collective;

/**
 * Keeps the weights as name => weight. Without a number, something counts once.
 *
 *     (new Field('weights', ['type' => 'weights']))->read([['what' => 'replies', 'weight' => '2'], ['what' => 'views']])  →  ['replies' => 2, 'views' => 1]
 */
return function (Field $field, array $rows): array {
    $weights = [];
    foreach ($rows as $row) { $weights[$row['what']] = $row['weight'] ?? 1; }
    return $weights;
};

<?php
namespace Collective;

/**
 * Checks conditions, whether they come from a form or as they are kept. Conditions in groups stay as they are written.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer', 'price' => 'Price']]);
 *     $field->read('[["any", [["deal", "is", "sell"], ["price", "more", 5]]]]')  →  [['any', [['deal', 'is', 'sell'], ['price', 'more', 5]]]]
 *     $field->read([['field' => 'Offer', 'is' => 'is', 'value' => 'sell']])  →  [['deal', 'is', 'sell']]
 *     $field->read([['field' => 'Offer', 'is' => 'strange', 'value' => 'sell']])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    $value = is_string($sent) ? json_decode($sent, true, 24) : $sent;
    $isGrouped = array_filter(is_array($value) ? $value : [], static fn ($one) => is_array($one) && in_array($one[0] ?? '', ['any', 'all', 'not'], true) && is_array($one[1] ?? null));
    return ($isGrouped ? Fields::get('structure') : Fields::get('rows'))->part('read')($field, $sent, $before);
};

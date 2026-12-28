<?php
namespace Collective;

/**
 * Says conditions in one sentence.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer', 'price' => 'Price']]);
 *     $field->text([['deal', 'is', 'sell'], ['price', 'filled']])  →  'Offer is “sell” and Price is filled in'
 */
return function (Field $field, mixed $value): string {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    $known = $field->known();
    return implode(' ' . t('and') . ' ', array_map(static fn ($one) => Condition::says(array_is_list($one) ? $one : [$one['field'] ?? '', $one['is'] ?? 'is', $one['value'] ?? ''], $known), array_filter((array) $value, 'is_array')));
};

<?php
namespace Collective;

/**
 * Shows each condition as a row. Conditions in groups, which a program or another network has made, are shown as they are
 * written, so that nothing of them gets lost.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer']]);
 *     str_contains($field->input([['deal', 'is', 'sell']], 'where'), 'name="where[0][field]"')  →  true
 *     str_contains($field->input([['any', [['deal', 'is', 'sell']]]], 'where'), '<textarea')  →  true
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $isGrouped = array_filter(is_array($value) ? $value : [], static fn ($one) => is_array($one) && in_array($one[0] ?? '', ['any', 'all', 'not'], true) && is_array($one[1] ?? null));
    return ($isGrouped ? Fields::get('structure') : Fields::get('rows'))->part('input')($field, $isGrouped ? Fields::get('structure')->part('text')($field, $value) : $value, $name, $attributes);
};

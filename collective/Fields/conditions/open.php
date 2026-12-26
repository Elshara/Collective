<?php
namespace Collective;

/**
 * Makes rows of conditions, which are kept as [field, comparison, value].
 *
 *     $field = new Field('where', ['type' => 'conditions']);
 *     $field->open([['deal', 'in', ['sell', 'rent']], ['price', 'filled']])  →  [['field' => 'deal', 'is' => 'in', 'value' => 'sell, rent'], ['field' => 'price', 'is' => 'filled', 'value' => '']]
 *     $field->open([['field' => 'deal', 'is' => 'is', 'value' => 'sell']])  →  [['field' => 'deal', 'is' => 'is', 'value' => 'sell']]
 */
return function (Field $field, mixed $value): array {
    if (is_string($value)) { $value = json_decode($value, true, 24); }
    $rows = [];
    foreach (array_filter((array) $value, 'is_array') as $row) {
        if (! array_is_list($row)) { $rows[] = $row; continue; }
        $wants = $row[2] ?? '';
        $rows[] = ['field' => $row[0] ?? '', 'is' => $row[1] ?? 'is', 'value' => is_array($wants) ? implode(', ', array_filter($wants, 'is_scalar')) : $wants];
    }
    return $rows;
};

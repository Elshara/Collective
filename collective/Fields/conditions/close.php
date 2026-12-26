<?php
namespace Collective;

/**
 * Keeps conditions the way they are used everywhere: [field, comparison, value].
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer', 'price' => 'Price']]);
 *     $field->read([['field' => 'offer', 'is' => 'in', 'value' => 'sell, rent'], ['field' => 'price', 'is' => 'between', 'value' => '5, 10'], ['field' => '', 'is' => 'is', 'value' => '']])  →  [['deal', 'in', ['sell', 'rent']], ['price', 'between', ['5', '10']]]
 *     $field->read([['price', 'filled']])  →  [['price', 'filled']]
 */
return function (Field $field, array $rows): array {
    return array_map(static function (array $row): array {
        $takes = Conditions::get($row['is'] ?? 'is')->takes;
        $value = (string) ($row['value'] ?? '');
        if ($takes === '') { return [$row['field'], $row['is']]; }
        return [$row['field'], $row['is'] ?? 'is', in_array($takes, ['values', 'two'], true) ? preg_split('/\s*[,;]\s*/', trim($value, " ,;")) : $value];
    }, $rows);
};

<?php
namespace Collective;

/**
 * Returns conditions the way the program keeps them. People write what they see, the title of a field and of an answer;
 * the program needs the names behind them, because they never change.
 *
 *     $fields = Field::list(['deal' => ['type' => 'choice', 'title' => 'Offer', 'options' => ['sell' => 'For sale', 'give' => 'To give away']], 'price' => ['title' => 'Price']]);
 *     Condition::written([['offer', 'is', 'for sale'], ['price', 'filled']], $fields)  →  [['deal', 'is', 'sell'], ['price', 'filled']]
 *     Condition::written([['any', [['deal', 'in', ['For sale', 'give']]]]], $fields)  →  [['any', [['deal', 'in', ['sell', 'give']]]]]
 *     Condition::written([['Colour', 'is', 'red']], $fields)  →  throws
 */
return function (array $conditions, array $fields): array {
    $called = [];
    foreach ($fields as $name => $field) { $called[mb_strtolower((string) $field->title)] ??= $name; }
    return array_map(static function (array $one) use ($fields, $called): array {
        if (in_array($one[0] ?? '', ['any', 'all', 'not'], true) && is_array($one[1] ?? null)) { return [$one[0], Condition::written($one[1], $fields)]; }
        $name = (string) ($one[0] ?? '');
        $one[0] = isset($fields[$name]) ? $name : ($called[mb_strtolower($name)] ?? throw new Problem(t('There is no field “{name}” here.', ['name' => $name])));
        $field = $fields[$one[0]];
        if (isset($one[2]) && $field->type()->can('options')) {
            $keys = array_change_key_case(array_flip(array_map('mb_strtolower', $field->options())));
            $key = static fn ($value) => is_scalar($value) ? (string) ($keys[mb_strtolower((string) $value)] ?? $value) : $value;
            $one[2] = is_array($one[2]) ? array_map($key, $one[2]) : $key($one[2]);
        }
        return $one;
    }, $conditions);
};

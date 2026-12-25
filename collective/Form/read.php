<?php
namespace Collective;

/**
 * Checks what has been filled in. Returns the values, and what is wrong: [name => value], [name => problem].
 *
 *     $fields = Field::list(['deal' => ['type' => 'choice', 'options' => ['sell' => 'Sell', 'give' => 'Give'], 'required' => true, 'title' => 'Deal'], 'price' => ['type' => 'number', 'title' => 'Price', 'required' => true, 'when' => [['deal', 'is', 'sell']]]]);
 *     Form::read($fields, ['deal' => 'sell', 'price' => '5'])  →  [['deal' => 'sell', 'price' => 5], []]
 *     Form::read($fields, ['deal' => 'give', 'price' => '5'])  →  [['deal' => 'give', 'price' => null], []]
 *     Form::read($fields, ['deal' => 'sell', 'price' => ''])[1]  →  ['price' => 'This is needed.']
 *     Form::read($fields, ['deal' => 'sell', 'price' => 'much'])[1]  →  ['price' => 'Please enter a number.']
 */
return function (array $fields, array $sent, array $before = [], string $prefix = ''): array {
    $values = $problems = [];
    foreach ($fields as $name => $field) {
        if ($field->computed) { continue; }
        if (! $field->applies($values + array_diff_key($sent, $fields))) { $values[$name] = null; continue; }
        // A formatted text comes with the format in a field of its own
        $given = $sent[$name] ?? null;
        if ($field->type()->is('rich') && isset($sent[$name . '_format']) && is_string($given)) { $given = ['text' => $given, 'format' => $sent[$name . '_format']]; }
        try {
            $values[$name] = ($prefix === '' ? $field : new Field($name, ['path' => "{$prefix}[$name]"] + $field->facts))->read($given, $before[$name] ?? null);
        } catch (Problem $problem) {
            $problems[$name] = $problem->getMessage();
            $values[$name] = is_scalar($given) || is_array($given) ? $given : null;
        }
    }
    foreach ($fields as $name => $field) {
        if (isset($problems[$name]) || $field->computed || ! $field->applies($values) || ! in_array($values[$name], [null, '', []], true)) { continue; }
        if ($field->required) { $problems[$name] = t('This is needed.'); }
        elseif ($field->needs && ! array_filter((array) $field->needs, static fn ($other) => ! in_array($values[$other] ?? null, [null, '', []], true))) { $problems[$name] = t('Please write something.'); }
    }
    return [$values, $problems];
};

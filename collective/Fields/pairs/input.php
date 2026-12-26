<?php
namespace Collective;

/**
 * Lines with two fields, and some empty ones to fill in.
 *
 *     substr_count((new Field('more', ['type' => 'pairs']))->input(['Colour' => 'red'], 'more'), '<input')  →  8
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $rows = [];
    $pairs = (array) $value;
    $empty = max(1, min(3, (int) $field->most - count($pairs)));
    foreach (array_merge(array_map(null, array_keys($pairs), array_values($pairs)), array_fill(0, $empty, ['', ''])) as $n => [$key, $text]) {
        $rows[] = Html::div(['class' => 'pair', 'data-new' => $n >= count($pairs), 'role' => 'group', 'aria-label' => t('Entry {n}', ['n' => $n + 1])], Html::input(['type' => 'text', 'name' => "{$name}[$n][name]", 'value' => (string) $key, 'maxlength' => 100, 'aria-label' => t('Name'), 'placeholder' => t('Name')]), Html::input(['type' => 'text', 'name' => "{$name}[$n][value]", 'value' => is_scalar($text) ? (string) $text : '', 'maxlength' => 500, 'aria-label' => t('Value'), 'placeholder' => t('Value')]));
    }
    return Html::div(['class' => 'pairs', 'data-does' => 'rows', 'data-name' => $name, 'data-most' => $field->most], $rows);
};

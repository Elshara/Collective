<?php
namespace Collective;

/**
 * Returns the values that a button can change in ideas of some kinds: name => field. They are those where one chooses among a few
 * answers, or ticks something off.
 *
 *     make('kind', ['name' => 'thing', 'title' => 'Thing', 'plural' => 'Things', 'fields' => [['name' => 'stage', 'type' => 'choice', 'title' => 'Stage', 'options' => ['new' => 'New', 'sold' => 'Sold']], ['name' => 'price', 'type' => 'money', 'title' => 'Price'], ['name' => 'checked', 'type' => 'done', 'title' => 'Checked']]], olivia());
 *     array_keys(Button::changes(['thing']))  →  ['stage', 'checked']
 *     [Button::changes(['thing', 'post']), Button::changes([])]  →  [[], []]
 */
return function (array $kinds): array {
    $kinds = array_filter($kinds, Kinds::exists(...)); // it can stand in the menu as well
    $all = array_map(static fn ($kind) => array_filter(Field::asked($kind), static fn ($field) => ! $field->column && ! $field->decides && ! $field->many && ! $field->grows && in_array($field->type()->name, ['choice', 'yes', 'done'], true)), array_values($kinds));
    return $all ? array_intersect_key(...$all) : [];
};

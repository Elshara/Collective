<?php
namespace Collective;

/**
 * Shows some fields of an idea in one line, separated by dots.
 *
 *     Idea::facts(make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell']), ['price', 'deal', 'stock'])  →  '€5 · For sale'
 */
return function (Idea $idea, array $names): Html {
    $fields = Field::all($idea->kind);
    $shown = [];
    foreach ($names as $name) {
        $field = $fields[$name] ?? null;
        $value = $idea->$name;
        if ($field && $value !== null && $value !== '' && $value !== [] && $field->applies($idea->data + $idea->row()) && Field::visible($field, $idea)) { $shown[] = $field->show($value, $idea); }
    }
    return Html::join($shown, ' · ');
};

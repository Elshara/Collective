<?php
namespace Collective;

/**
 * Shows some fields of a thing in one line, separated by dots.
 *
 *     Thing::facts(make('product', ['title' => 'Spade', 'price' => ['amount' => '5.00', 'currency' => 'EUR'], 'deal' => 'sell']), ['price', 'deal', 'stock'])  →  '€5 · For sale'
 */
return function (Thing $thing, array $names): Html {
    $fields = Field::all($thing->kind);
    $shown = [];
    foreach ($names as $name) {
        $field = $fields[$name] ?? null;
        $value = $thing->$name;
        if ($field && $value !== null && $value !== '' && $value !== [] && $field->applies($thing->data + $thing->row()) && Field::visible($field, $thing)) { $shown[] = $field->show($value, $thing); }
    }
    return Html::join($shown, ' · ');
};

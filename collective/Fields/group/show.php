<?php
namespace Collective;

/**
 * Shows the values with their names.
 *
 *     $field = new Field('size', ['type' => 'group', 'fields' => ['w' => ['type' => 'number', 'title' => 'Width']]]);
 *     (string) $field->show(['w' => 5])  →  '<dl class="facts"><div><dt>Width</dt><dd>5</dd></div></dl>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    $rows = [];
    foreach (Field::list((array) $field->fields) as $name => $part) { if (isset($value[$name])) { $rows[] = Html::div(Html::dt(t((string) ($part->title ?? $name))), Html::dd($part->show($value[$name], $thing))); } }
    return $rows ? Html::dl(['class' => 'facts'], $rows) : Html::raw('');
};

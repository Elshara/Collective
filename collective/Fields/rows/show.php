<?php
namespace Collective;

/**
 * Shows the rows as a table.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name']]]);
 *     str_contains($field->show([['name' => 'Rome']]), '<td>Rome</td>')  →  true
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    $rows = array_values(array_filter((array) $value, 'is_array'));
    if (! $rows) { return Html::raw(''); }
    $fields = array_filter($field->fields($rows[0]), static fn ($one) => array_filter(array_column($rows, $one->name), static fn ($of) => $of !== null && $of !== '') !== []);
    return Html::div(['class' => 'sheet'], Html::table(Html::thead(Html::tr(array_map(static fn ($one) => Html::th(t((string) $one->title), ['scope' => 'col']), array_values($fields)))), Html::tbody(array_map(static fn ($row) => Html::tr(array_map(static fn ($one) => Html::td(isset($row[$one->name]) ? $one->show($row[$one->name], $thing) : null), array_values($fields))), $rows))));
};

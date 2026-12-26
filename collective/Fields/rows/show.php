<?php
namespace Collective;

/**
 * Shows a table with the columns that are filled in, or the values below each other if there is only one.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['town' => ['title' => 'Town'], 'days' => ['type' => 'number', 'title' => 'Days']]]);
 *     (string) $field->show([['town' => 'Rome', 'days' => 2]])  →  '<div class="wide"><table><thead><tr><th scope="col">Town</th><th scope="col">Days</th></tr></thead><tbody><tr><td>Rome</td><td>2</td></tr></tbody></table></div>'
 *     (string) $field->show([['town' => 'Rome'], ['town' => 'Oslo']])  →  '<ul><li>Rome</li><li>Oslo</li></ul>'
 *     (string) $field->show(null)  →  ''
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    $rows = $field->open($value);
    if (! $rows) { return Html::raw(''); }
    $isFilled = static fn ($value) => $value !== null && $value !== '' && $value !== [];
    $fields = array_values(array_filter($field->fields($rows[0]), static fn ($one) => ! $one->type()->is('hidden') && array_filter(array_column($rows, $one->name), $isFilled)));
    $cell = static fn (Field $one, array $row) => $isFilled($row[$one->name] ?? null) ? $one->show($row[$one->name], $idea) : null;
    if (count($fields) === 1) { return Html::ul(array_map(static fn ($row) => Html::li($cell($fields[0], $row)), array_values(array_filter($rows, static fn ($row) => $isFilled($row[$fields[0]->name] ?? null))))); }
    return Html::div(['class' => 'wide'], Html::table(Html::thead(Html::tr(array_map(static fn ($one) => Html::th(t((string) ($one->title ?? $one->name)), ['scope' => 'col']), $fields))),
        Html::tbody(array_map(static fn ($row) => Html::tr(array_map(static fn ($one) => Html::td($cell($one, $row)), $fields)), $rows))));
};

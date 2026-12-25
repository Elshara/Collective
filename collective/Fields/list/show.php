<?php
namespace Collective;

/**
 * Shows a table, or the values below each other if there is only one field.
 *
 *     $field = new Field('stops', ['type' => 'list', 'fields' => ['town' => ['title' => 'Town'], 'days' => ['type' => 'number', 'title' => 'Days']]]);
 *     (string) $field->show([['town' => 'Rome', 'days' => 2]])  →  '<div class="wide"><table><thead><tr><th scope="col">Town</th><th scope="col">Days</th></tr></thead><tbody><tr><td>Rome</td><td>2</td></tr></tbody></table></div>'
 */
return function (Field $field, mixed $value, ?Thing $thing = null): Html {
    if (! $value) { return Html::raw(''); }
    $fields = Field::list((array) $field->fields);
    if (count($fields) === 1) { $only = reset($fields); return Html::ul(array_map(static fn ($entry) => Html::li($only->show($entry[$only->name] ?? null, $thing)), (array) $value)); }
    return Html::div(['class' => 'wide'], Html::table(Html::thead(Html::tr(array_map(static fn ($part) => Html::th(['scope' => 'col'], t((string) ($part->title ?? $part->name))), array_values($fields)))),
        Html::tbody(array_map(static fn ($entry) => Html::tr(array_map(static fn ($part) => Html::td(isset($entry[$part->name]) ? $part->show($entry[$part->name], $thing) : ''), array_values($fields))), (array) $value))));
};

<?php
namespace Collective;

/**
 * Lists the fields that are asked, for the page of a kind.
 *
 *     (string) (new Field('fields', ['type' => 'fields']))->show([['title' => 'Minutes', 'type' => 'number'], ['title' => 'Steps', 'type' => 'rows', 'fields' => [['title' => 'What']]], ['name' => 'spot', 'base' => true, 'off' => true]])  →  '<ul><li>Minutes <span class="muted">Number</span></li><li>Steps <span class="muted">List with several fields</span><ul><li>What <span class="muted">Line of text</span></li></ul></li></ul>'
 *     (string) (new Field('fields', ['type' => 'fields']))->show(null)  →  ''
 */
return function (Field $field, mixed $value, ?Idea $idea = null): Html {
    $rows = $field->open($idea?->kind === 'kind' && $value ? $idea->values()['fields'] : $value);
    $rows = array_filter($rows, static fn ($row) => empty($row['off']));
    return $rows ? Html::ul(array_map(static fn ($row) => Html::li((string) ($row['title'] ?? $row['name'] ?? ''), ' ', Html::span(t((string) Fields::find((string) ($row['type'] ?? 'line'))?->title), ['class' => 'muted']), empty($row['fields']) ? null : $field->show($row['fields'])), $rows)) : Html::raw('');
};

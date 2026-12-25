<?php
namespace Collective;

/**
 * Checks every row. Empty rows are left out.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name', 'required' => true], 'size' => ['type' => 'number', 'title' => 'Size', 'default' => 1]]]);
 *     $field->read([['name' => 'Rome', 'size' => '2'], ['name' => '', 'size' => '1']])  →  [['name' => 'Rome', 'size' => 2]]
 *     $field->read([['name' => '', 'size' => '5']])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent)) { $sent = json_decode($sent, true); }
    $rows = [];
    foreach (array_values(array_filter((array) $sent, 'is_array')) as $n => $row) {
        $fields = $field->fields($row);
        [$values, $problems] = Form::read($fields, $row + ['_form' => 1], [], ($field->path ?? $field->name) . "[$n]");
        $said = array_filter($values, static fn ($value, $name) => $value !== null && $value !== '' && $value !== [] && $value !== false && $value != $fields[$name]->default, ARRAY_FILTER_USE_BOTH);
        if (! $said) { continue; }
        if ($problems) { $first = array_key_first($problems); throw new Problem(t('Row {n}, {field}: {problem}', ['n' => $n + 1, 'field' => t((string) $fields[$first]->title), 'problem' => $problems[$first]]), $field->name); }
        $rows[] = array_filter($values, static fn ($value) => $value !== null && $value !== '');
        if (count($rows) >= (int) $field->most) { break; }
    }
    return $rows ?: null;
};

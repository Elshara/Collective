<?php
namespace Collective;

/**
 * Checks every row. Empty rows are left out.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'most' => 2, 'fields' => ['name' => ['title' => 'Name', 'required' => true], 'size' => ['type' => 'number', 'title' => 'Size', 'default' => 1]]]);
 *     $field->read([['name' => 'Rome', 'size' => '2'], ['name' => '', 'size' => '1']])  →  [['name' => 'Rome', 'size' => 2]]
 *     $field->read('[{"name": "Rome"}]')  →  [['name' => 'Rome']]
 *     [$field->read(''), $field->read([])]  →  [null, null]
 *     $field->read([['name' => '', 'size' => '5']])  →  throws
 *     $field->read([['name' => 'Rome'], ['name' => 'Oslo'], ['name' => 'Bern']])  →  throws
 *     $field->read('[{"name":')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent) && trim($sent) !== '' && ! is_array(json_decode($sent, true, 24))) { throw new Problem(t('This cannot be read. Is a bracket or a comma missing?'), $field->name); }
    $rows = [];
    $was = $field->open($before);
    foreach ($field->open($sent) as $n => $row) {
        $fields = $field->fields($row);
        [$values, $problems] = Form::read($fields, $row + ['_form' => 1], $was[$n] ?? [], ($field->path ?? $field->name) . "[$n]");
        $said = array_filter($values, static fn ($value, $name) => $value !== null && $value !== '' && $value !== [] && $value !== false && $value != $fields[$name]->default, ARRAY_FILTER_USE_BOTH);
        if (! $said) { continue; }
        if ($problems) { $first = array_key_first($problems); throw new Problem(t('Row {n}, {field}: {problem}', ['n' => $n + 1, 'field' => t((string) $fields[$first]->title), 'problem' => $problems[$first]]), $field->name); }
        $rows[] = array_filter($values, static fn ($value) => $value !== null && $value !== '');
    }
    if (count($rows) > (int) $field->most) { throw new Problem(t('Please enter at most {most}.', ['most' => (int) $field->most]), $field->name); }
    return $field->close($rows) ?: null;
};

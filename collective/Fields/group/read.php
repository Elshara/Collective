<?php
namespace Collective;

/**
 * Checks the fields of the group.
 *
 *     $field = new Field('size', ['type' => 'group', 'fields' => ['w' => ['type' => 'number', 'title' => 'Width', 'required' => true], 'note' => []]]);
 *     $field->read(['w' => '5', 'other' => 'x'])  →  ['w' => 5]
 *     $field->read(['w' => ''])  →  null
 *     $field->read(['w' => 'wide'])  →  throws
 *     $field->read(['w' => '', 'note' => 'abc'])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent) && $sent !== '' && $sent[0] === '{') { $sent = json_decode($sent, true); }
    [$values, $problems] = Form::read(Field::list((array) $field->fields), (array) $sent, (array) $before, $field->path ?? $field->name);
    $values = array_filter($values, static fn ($value) => $value !== null && $value !== false && $value !== '');
    if (! $values) { return null; }
    foreach ($problems as $name => $problem) { throw new Problem(t((string) (Field::list((array) $field->fields)[$name]?->title ?? '')) . ': ' . $problem, $field->name); }
    return $values;
};

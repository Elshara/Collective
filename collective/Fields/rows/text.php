<?php
namespace Collective;

/**
 * Returns the rows as lines, for searching and for tables.
 *
 *     $field = new Field('stops', ['type' => 'rows', 'fields' => ['name' => ['title' => 'Name'], 'at' => ['title' => 'Time']]]);
 *     $field->text([['name' => 'Rome', 'at' => '9:00'], ['name' => 'Oslo']])  →  "Rome, 9:00\nOslo"
 */
return function (Field $field, mixed $value): string {
    return implode("\n", array_map(static function ($row) use ($field) { return implode(', ', array_filter(array_map(static fn ($one) => isset($row[$one->name]) ? $one->text($row[$one->name]) : '', $field->fields($row)), static fn ($text) => $text !== '')); }, array_filter((array) $value, 'is_array')));
};

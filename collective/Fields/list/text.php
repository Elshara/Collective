<?php
namespace Collective;

/**
 * Writes one entry in each line.
 *
 *     (new Field('stops', ['type' => 'list', 'fields' => ['town' => []]]))->text([['town' => 'Rome'], ['town' => 'Oslo']])  →  "Rome\nOslo"
 */
return function (Field $field, mixed $value): string {
    $text = Fields::get('group')->part('text');
    return implode("\n", array_map(static fn ($entry) => $text($field, $entry), (array) $value));
};

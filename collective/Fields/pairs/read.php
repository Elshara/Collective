<?php
namespace Collective;

/**
 * Reads the names and values.
 *
 *     $field = new Field('more', ['type' => 'pairs']);
 *     $field->read([['name' => 'Colour', 'value' => 'red'], ['name' => '', 'value' => '']])  →  ['Colour' => 'red']
 *     $field->read("Colour: red\nSize: 5")  →  ['Colour' => 'red', 'Size' => '5']
 *     $field->read('')  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent)) { $sent = array_map(static fn ($line) => array_combine(['name', 'value'], array_pad(preg_split('/\s*[:=]\s*/', $line, 2), 2, '')), Text::lines($sent)); }
    $pairs = [];
    foreach ((array) $sent as $name => $pair) {
        if (is_scalar($pair)) { $pair = ['name' => $name, 'value' => $pair]; }
        $key = is_scalar($pair['name'] ?? null) ? mb_substr(trim(\Collective_Text::clean((string) $pair['name'])), 0, 100) : '';
        $text = is_scalar($pair['value'] ?? null) ? mb_substr(trim(\Collective_Text::clean((string) $pair['value'])), 0, 500) : '';
        if ($key !== '' && $text !== '') { $pairs[$key] = $text; }
    }
    return array_slice($pairs, 0, (int) $field->most, true) ?: null;
};

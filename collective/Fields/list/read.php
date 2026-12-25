<?php
namespace Collective;

/**
 * Checks each entry and leaves out empty ones.
 *
 *     $field = new Field('stops', ['type' => 'list', 'fields' => ['town' => ['title' => 'Town', 'required' => true], 'days' => ['type' => 'number', 'title' => 'Days']]]);
 *     $field->read([['town' => 'Rome', 'days' => '2'], ['town' => ''], ['town' => 'Oslo']])  →  [['town' => 'Rome', 'days' => 2], ['town' => 'Oslo']]
 *     $field->read('')  →  null
 *     $field->read([['days' => '2']])  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?array {
    if (is_string($sent)) { $sent = json_decode($sent, true); }
    $entries = [];
    $read = Fields::get('group')->part('read');
    foreach (is_array($sent) ? $sent : [] as $n => $entry) {
        $entry = $read(new Field($field->name, ['fields' => $field->fields, 'path' => ($field->path ?? $field->name) . "[$n]"]), $entry, $before[$n] ?? null);
        if ($entry !== null) { $entries[] = $entry; }
    }
    if (count($entries) > (int) $field->most) { throw new Problem(t('Please enter at most {most}.', ['most' => (int) $field->most]), $field->name); }
    return $entries ?: null;
};

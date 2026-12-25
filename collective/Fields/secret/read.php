<?php
namespace Collective;

/**
 * Encrypts what has been entered. An empty field keeps what was there; a single minus removes it.
 *
 *     $field = new Field('key', ['type' => 'secret']);
 *     Secret::open($field->read('hunter2'))  →  'hunter2'
 *     $field->read('', 'before')  →  'before'
 *     $field->read('-', 'before')  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return is_string($before) ? $before : null; }
    return $text === '-' ? null : Secret::seal($text);
};

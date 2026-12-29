<?php
namespace Collective;

/**
 * Understands which function somebody means, and keeps its short name.
 *
 *     Person::current(ada());
 *     $field = new Field('what', ['type' => 'entry']);
 *     [$field->read('page:search'), $field->read('Import'), $field->read('')]  →  ['page:search', 'page:import', null]
 *     $field->read('no such thing')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent) : '';
    if ($text === '') { return null; }
    if ($text === $before) { return $text; }
    try { return Menu::at()->written($text); } catch (Problem $problem) { throw new Problem($problem->getMessage(), $field->name); }
};

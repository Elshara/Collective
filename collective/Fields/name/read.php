<?php
namespace Collective;

/**
 * Checks a name that is used in an address: it must not be taken, and it must not be that of a page of the program.
 *
 *     $field = new Field('name', ['type' => 'name']);
 *     $field->read('Garden Friends')  →  'garden-friends'
 *     $field->read('')  →  null
 *     $field->read('manage')  →  throws
 *     $space = make('space', ['name' => 'orchard']);
 *     $field->read('orchard')  →  throws
 *     $field->read('orchard', 'orchard')  →  'orchard'
 *     Kinds::get('any'); (new Field('name', ['type' => 'name', 'isTaken' => fn ($name) => $name === 'photo']))->read('Photo')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    $text = is_scalar($sent) ? trim((string) $sent, " \t\n/@") : '';
    if ($text === '') { return null; }
    if ($text === $before) { return $text; }
    $name = $field->free ? Text::name($text) : strtr(Text::slug($text, 60), ['_' => '-']);
    if (strlen($name) < (int) $field->least) { throw new Problem(t('This address is too short.'), $field->name); }
    if (! $field->free && Page::taken($name) || $field->isTaken instanceof \Closure && ($field->isTaken)($name)) { throw new Problem(t('This address is taken. Please choose another one.'), $field->name); }
    return $name;
};

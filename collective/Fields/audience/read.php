<?php
namespace Collective;

/**
 * Checks who has been chosen. Nothing means: as usual.
 *
 *     $field = new Field('audience', ['type' => 'audience']);
 *     [$field->read('friends'), $field->read('My friends'), $field->read('')]  →  ['friends', 'friends', '']
 *     $field->read('aliens')  →  throws
 */
return function (Field $field, mixed $sent, mixed $before = null): string {
    $value = is_scalar($sent) ? trim((string) $sent) : '';
    // Programs may say "everyone" where nobody else can be chosen: they see what becomes of it
    if ($value === '' || $value === 'everyone' && ! $field->options) { return $value; }
    if ($value === 'place' && $field->isLoose) { throw new Problem(t('It is not in a space.'), $field->name); }
    return (string) Fields::get('choice')->part('read')($field, $value, $before);
};

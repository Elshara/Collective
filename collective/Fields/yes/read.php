<?php
namespace Collective;

/**
 * Reads a box that has been ticked or not.
 *
 *     $field = new Field('remote', ['type' => 'yes']);
 *     [$field->read('1'), $field->read(''), $field->read('no'), $field->read(true), $field->read('Yes')]  →  [true, false, false, true, true]
 */
return function (Field $field, mixed $sent, mixed $before = null): bool {
    if (is_string($sent)) { return ! in_array(mb_strtolower(trim($sent)), ['', '0', 'no', 'n', 'false', 'off', mb_strtolower(t('No'))], true); }
    return (bool) $sent;
};

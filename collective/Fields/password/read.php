<?php
namespace Collective;

/**
 * Takes a password exactly as it has been entered.
 *
 *     (new Field('password', ['type' => 'password']))->read(' a b ')  →  ' a b '
 */
return function (Field $field, mixed $sent, mixed $before = null): ?string {
    return is_string($sent) && $sent !== '' ? substr($sent, 0, 1000) : null;
};

<?php
namespace Collective;

/**
 * Passwords are never kept for searching.
 *
 *     (new Field('password', ['type' => 'password']))->index('secret')  →  []
 */
return function (Field $field, mixed $value): array {
    return [];
};

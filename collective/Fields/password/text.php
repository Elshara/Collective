<?php
namespace Collective;

/**
 * Never shows a password, not even to whoever has just entered it.
 *
 *     (new Field('password', ['type' => 'password']))->text('secret')  →  ''
 */
return function (Field $field, mixed $value): string {
    return '';
};

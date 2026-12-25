<?php
namespace Collective;

/**
 * Never tells the secret.
 *
 *     (new Field('key', ['type' => 'secret']))->text('sealed…')  →  '•••'
 */
return function (Field $field, mixed $value): string {
    return $value ? '•••' : '';
};

<?php
namespace Collective;

/**
 * Says the answers one after the other.
 *
 *     (new Field('options', ['type' => 'answers']))->text(['s' => 'Small', 'l' => 'Large'])  →  'Small, Large'
 */
return function (Field $field, mixed $value): string {
    return implode(', ', (new Field('options', ['type' => 'choice', 'options' => $value ?: [], 'literal' => true]))->options());
};

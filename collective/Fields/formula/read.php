<?php
namespace Collective;

/**
 * Nothing that is sent counts; the value is calculated when the thing is saved.
 *
 *     (new Field('total', ['type' => 'formula', 'formula' => '{a} * 2']))->read('99')  →  null
 */
return function (Field $field, mixed $sent, mixed $before = null): mixed {
    return null;
};

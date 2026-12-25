<?php
namespace Collective;

/**
 * Formatted text can be searched, but not sorted by.
 *
 *     (new Field('text', ['type' => 'rich']))->index('<p>Hello</p>')  →  []
 */
return function (Field $field, mixed $value): array {
    return [];
};

<?php
namespace Collective;

/**
 * Lists are searched, but not sorted by, unless the field has the fact "filter".
 *
 *     (new Field('steps', ['type' => 'lines']))->index(['one'])  →  []
 *     (new Field('steps', ['type' => 'lines', 'filter' => true]))->index(['one'])  →  [['one', null]]
 */
return function (Field $field, mixed $value): array {
    return $field->filter ? array_map(static fn ($line) => [$line, null], array_filter((array) $value, 'is_string')) : [];
};

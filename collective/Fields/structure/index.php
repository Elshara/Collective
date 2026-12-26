<?php
namespace Collective;

/**
 * Nothing is sorted or filtered by a value with parts.
 *
 *     (new Field('x', ['type' => 'structure']))->index(['a' => 1])  →  []
 */
return function (Field $field, mixed $value): array { return []; };

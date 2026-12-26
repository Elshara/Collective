<?php
namespace Collective;

/**
 * Returns what has been filled in.
 *
 *     (new Field('said', ['type' => 'said']))->text(['flower' => ['roses', null, 0], '2' => ['tulips', null, 0]])  →  'flower: roses, tulips'
 */
return fn (Field $field, mixed $value): string => implode(', ', array_map(static fn ($name, $one) => (is_int($name) ? '' : "$name: ") . (string) (((array) $one)[0] ?? ''), array_keys((array) $value), (array) $value));

<?php
namespace Collective;

/**
 * Returns the address that a format has, because it is not taken by another one.
 *
 *     [Actions::get('shape')->before([], ['kind' => 'photo']), Actions::get('shape')->before([], [])]  →  [['address' => 'photos'], []]
 */
return function (array $ideas, array $values = []): array {
    $kind = Kinds::find(is_string($values['kind'] ?? null) ? $values['kind'] : '');
    return $kind ? ['address' => (string) $kind->address] : [];
};

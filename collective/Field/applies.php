<?php
namespace Collective;

/**
 * Returns whether a field is needed at all, given what has been filled in elsewhere.
 *
 *     $field = new Field('price', ['when' => [['deal', 'is', 'sell']]]);
 *     [$field->applies(['deal' => 'sell']), $field->applies(['deal' => 'give'])]  →  [true, false]
 */
return function (Field $field, array $values): bool {
    return ! $field->when || Condition::all((array) $field->when, static fn ($name) => $values[$name] ?? null);
};

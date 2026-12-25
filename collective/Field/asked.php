<?php
namespace Collective;

/**
 * Returns the fields of a kind that people fill in: without calculated ones, and without those that belong to actions,
 * such as "pinned".
 *
 *     isset(Field::asked('post')['text'])  →  true
 *     isset(Field::asked('post')['pinned'])  →  false
 */
return function (string $kind): array {
    return array_filter(Field::all($kind), static fn ($field) => ! $field->auto && ! $field->computed);
};

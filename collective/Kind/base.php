<?php
namespace Collective;

/**
 * Returns the fields that a kind has without the changes of the owner, as people fill them in: name => Field. A kind that
 * somebody has made begins with those that every idea has.
 *
 *     array_keys(Kind::base('photo'))  →  ['image', 'title', 'text', 'taken', 'spot', 'licence', 'tags', 'audience', 'place', 'language']
 *     array_keys(Kind::base('recipe'))  →  ['title', 'text', 'tags', 'audience', 'place', 'language']
 */
return function (string $name): array {
    $facts = Kinds::get('any')->facts['fields'];
    $own = Reader::facts('Kinds', $name) ?? [];
    if (isset($own['like'])) { $facts = Field::merge($facts, Reader::facts('Kinds', $own['like'])['fields'] ?? []); }
    return array_filter(Field::list(Field::merge($facts, $own['fields'] ?? [])), static fn ($field) => ! $field->auto && ! $field->computed);
};

<?php
namespace Collective;

/**
 * Returns the fields that a format has without the changes of the owner, as people fill them in: name => Field. One that somebody has made
 * begins with those that every idea has, and with everything that comes with what it is like.
 *
 *     array_keys(Kind::base('photo'))  →  ['image', 'title', 'text', 'taken', 'spot', 'licence', 'tags', 'audience', 'place', 'language']
 *     array_keys(Kind::base('recipe'))  →  ['title', 'text', 'tags', 'audience', 'place', 'language']
 *     [isset(Kind::base('tasting', 'event')['time']), isset(Kind::base('photo', 'event')['time']), isset(Kind::base('tasting', 'nonsense')['time'])]  →  [true, false, false]
 */
return function (string $name, string $like = ''): array {
    $own = Reader::facts('Kinds', $name);
    if ($own === null && $like !== '' && Kinds::exists($like)) { return Field::asked($like); }
    $facts = Kinds::get('any')->facts['fields'];
    if (isset($own['like'])) { $facts = Field::merge($facts, Reader::facts('Kinds', $own['like'])['fields'] ?? []); }
    return array_filter(Field::list(Field::merge($facts, $own['fields'] ?? [])), static fn ($field) => ! $field->auto && ! $field->computed);
};

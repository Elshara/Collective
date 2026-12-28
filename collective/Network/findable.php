<?php
namespace Collective;

/**
 * Returns the kinds of ideas that search engines should find.
 *
 *     array_intersect(['photo', 'story', 'person', 'tag', 'comment'], Network::findable())  →  [0 => 'photo', 2 => 'person', 3 => 'tag']
 */
return function (): array {
    $guest = Person::guest();
    $kinds = array_keys(array_filter(Kind::used(), static fn ($kind) => $kind->group === 'content'));
    return array_values(array_filter(array_unique([...$kinds, ...(Kind::isOn(Kinds::get('space')) ? ['space'] : []), 'page', 'person', 'tag']), static fn ($kind) => $guest->may('see', $kind)));
};

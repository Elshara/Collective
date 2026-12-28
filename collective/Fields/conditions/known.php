<?php
namespace Collective;

/**
 * Returns the fields that a condition can be about: name => Field. The fact "among" names them, with their titles alone or as they are; without
 * it, it is every field by which lists can be filtered.
 *
 *     $field = new Field('where', ['type' => 'conditions', 'among' => ['deal' => 'Offer', 'sold' => new Field('sold', ['type' => 'yes', 'title' => 'Sold'])]]);
 *     array_map(fn ($one) => $one->title, $field->known())  →  ['deal' => 'Offer', 'sold' => 'Sold']
 *     isset((new Field('where', ['type' => 'conditions']))->known()['tags'])  →  true
 */
return function (Field $field): array {
    $among = $field->among;
    if ($among === null) { return (new View([]))->fields(); }
    $among = $among instanceof \Closure ? $among() : (array) $among;
    return array_combine(array_keys($among), array_map(static fn ($name, $one) => $one instanceof Field ? $one : new Field((string) $name, ['title' => (string) $one]), array_keys($among), $among));
};

<?php
namespace Collective;

/**
 * Returns by what lists can be sorted.
 *
 *     (new Field('sort', ['type' => 'measure']))->options()['newest']  →  'Newest'
 */
return function (Field $field): array {
    $words = array_filter(Measures::all(), static fn ($word) => ! $word->inner);
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    return array_map(static fn ($word) => t((string) $word->title), $words);
};

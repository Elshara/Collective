<?php
namespace Collective;

/**
 * Returns the ways in which lists can be shown.
 *
 *     (new Field('display', ['type' => 'display']))->options()['cards']  →  'Cards'
 */
return function (Field $field): array {
    $words = array_filter(Displays::all(), static fn ($word) => ! $word->inner);
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    return array_map(static fn ($word) => t((string) $word->title), $words);
};

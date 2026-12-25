<?php
namespace Collective;

/**
 * Returns all looks.
 *
 *     (new Field('theme', ['type' => 'theme']))->options()['garden']  →  'Garden'
 */
return function (Field $field): array {
    $looks = Looks::all();
    uasort($looks, static fn ($a, $b) => $a->order <=> $b->order);
    return array_map(static fn ($look) => t((string) $look->title), $looks);
};

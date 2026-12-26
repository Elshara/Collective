<?php
namespace Collective;

/**
 * Returns the formats in which things can be taken along: name => word. Those that have no use for any of the kinds are
 * left out.
 *
 *     array_slice(array_keys(Export::formats()), 0, 2)  →  ['archive', 'folders']
 *     isset(Export::formats(['post' => 3])['vcf'])  →  false
 */
return static function (array $kinds = []): array {
    $words = array_filter(Formats::all(), static fn ($word) => in_array('export', (array) $word->for, true) && (! $kinds || ! $word->kinds || array_intersect((array) $word->kinds, array_keys($kinds))));
    uasort($words, static fn ($a, $b) => ($a->rank ?? 90) <=> ($b->rank ?? 90) ?: $a->order <=> $b->order);
    return $words;
};

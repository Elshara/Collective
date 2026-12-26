<?php
namespace Collective;

/**
 * Finds out what kind of host this is.
 *
 *     Host::here() instanceof Word  →  true
 *     Host::here()->fits()  →  true
 */
return function (): Word {
    static $here = null;
    if ($here) { return $here; }
    $words = Hosts::all();
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    foreach ($words as $word) { if ($word->fits()) { return $here = $word; } }
    return $here = Hosts::get('any');
};

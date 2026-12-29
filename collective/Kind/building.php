<?php
namespace Collective;

/**
 * Returns the kinds of building blocks from which a network is made, in their order: pages, lists, buttons and so on. What does not work yet is not among them.
 *
 *     [isset(Kind::building()['page']), isset(Kind::building()['post']), isset(Kind::building()['automation'])]  →  [true, false, false]
 */
return static function (): array {
    $kinds = array_filter(Kinds::all(), static fn ($kind) => $kind->group === 'building' && ($kind->facts['on'] ?? true));
    uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
    return $kinds;
};

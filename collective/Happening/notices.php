<?php
namespace Collective;

/**
 * Returns the notices that go out after an action, the most important first: name => word.
 *
 *     array_keys(Happening::notices('like'))  →  ['like']
 *     array_slice(array_keys(Happening::notices('reply')), 0, 2)  →  ['reply', 'talk']
 *     Happening::notices('sign_out')  →  []
 */
return function (string $action): array {
    $notices = array_filter(Notices::all(), static fn ($notice) => Happening::heard($action, $notice->on ?? []));
    uasort($notices, static fn ($a, $b) => $a->order <=> $b->order);
    return $notices;
};

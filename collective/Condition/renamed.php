<?php
namespace Collective;

/**
 * Returns conditions in which a field has another name, or without those that ask for it if it is gone.
 *
 *     $when = [['deal', 'is', 'sell'], ['any', [['deal', 'filled'], ['price', 'less', 5]]]];
 *     Condition::renamed($when, 'deal', 'offer')  →  [['offer', 'is', 'sell'], ['any', [['offer', 'filled'], ['price', 'less', 5]]]]
 *     Condition::renamed($when, 'deal', null)  →  [['any', [['price', 'less', 5]]]]
 *     Condition::renamed([['any', [['deal', 'filled']]]], 'deal', null)  →  []
 */
return function (array $conditions, string $from, ?string $to): array {
    $kept = [];
    foreach ($conditions as $one) {
        if (in_array($one[0] ?? '', ['any', 'all', 'not'], true) && is_array($one[1] ?? null)) {
            if ($inside = Condition::renamed($one[1], $from, $to)) { $kept[] = [$one[0], $inside]; }
            continue;
        }
        if (($one[0] ?? '') === $from) { if ($to === null) { continue; } $one[0] = $to; }
        $kept[] = $one;
    }
    return $kept;
};

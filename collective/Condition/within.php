<?php
namespace Collective;

/**
 * Writes conditions for the browser: with the names that the controls have in the form, which are longer in a row.
 *
 *     Condition::within([['deal', 'is', 'sell']], '')  →  [['deal', 'is', 'sell']]
 *     Condition::within([['any', [['deal', 'is', 'sell'], ['deal', 'empty']]]], 'offers[2]')  →  [['any', [['offers[2][deal]', 'is', 'sell'], ['offers[2][deal]', 'empty']]]]
 */
return function (array $conditions, string $prefix): array {
    if ($prefix === '') { return $conditions; }
    return array_map(static function (array $one) use ($prefix): array {
        if (in_array($one[0], ['any', 'all', 'not'], true) && is_array($one[1] ?? null)) { return [$one[0], Condition::within($one[1], $prefix)]; }
        $one[0] = "{$prefix}[$one[0]]";
        return $one;
    }, $conditions);
};

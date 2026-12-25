<?php
namespace Collective;

/**
 * Returns how many things there are.
 *
 *     Find::kind('quote')->count()  →  0
 *     make('quote', ['text' => 'A']);
 *     Find::kind('quote')->count()  →  1
 */
return function (Find $find): int {
    [$joins, $where, $values] = $find->sql();
    return (int) Db::value("SELECT COUNT(*) FROM {thing} t $joins WHERE $where", $values);
};

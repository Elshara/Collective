<?php
namespace Collective;

/**
 * Returns the numbers of the people who look after a space; with true, only of its hosts.
 *
 *     $space = make('space', [], ada()); $space->admit(ben(), 'guide'); $space->admit(cora());
 *     [$space->guides(), $space->guides(true)]  →  [[ada()->id, ben()->id], [ada()->id]]
 */
return function (Space $space, bool $onlyHosts = false): array {
    $roles = $onlyHosts ? ['host'] : ['host', 'guide'];
    return array_values(array_unique(array_map('intval', array_merge([$space->person], Db::column('SELECT source FROM {link} WHERE target = ? AND relation = \'member\' AND value IN (' . Db::marks($roles) . ') ORDER BY source', array_merge([$space->id], $roles))))));
};

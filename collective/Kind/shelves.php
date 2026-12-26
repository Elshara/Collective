<?php
namespace Collective;

/**
 * Returns the kinds in which other ideas can be put together, and that can be attached to everything: name => Word. With
 * $kinds, only those that take all of these. What is made for them comes first, then what only points to them.
 *
 *     array_keys(Kind::shelves())  →  ['album', 'project', 'folder', 'collection']
 *     array_keys(Kind::shelves(['photo']))  →  ['album', 'collection', 'project', 'folder']
 *     array_keys(Kind::shelves(['photo', 'post']))  →  ['collection', 'project', 'folder']
 *     Kind::shelves(['tag'])  →  []
 */
return function (array $kinds = []): array {
    $shelves = array_filter(Kind::used(), static fn ($one) => $one->attaches && ! array_diff($kinds, Kind::holds($one, true)));
    $rank = static fn (Word $one) => [! $kinds || ! array_diff($kinds, (array) $one->holds) ? 0 : ($one->refers ? 1 : 2), $one->order, $one->name];
    uasort($shelves, static fn ($a, $b) => $rank($a) <=> $rank($b));
    return $shelves;
};

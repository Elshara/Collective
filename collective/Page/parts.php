<?php
namespace Collective;

/**
 * Returns the pages that belong to a part of the network, such as "settings" or "manage", in groups: group => [address =>
 * Word]. Pages that the person may not open are left out.
 *
 *     array_keys(Page::parts('settings', ada())[''])[0]  →  '/settings'
 *     Page::parts('manage', ada())  →  []
 *     isset(Page::parts('manage', cora())['People']['/manage/people'])  →  true
 */
return function (string $part, ?Person $person = null): array {
    $person ??= Person::current();
    $words = array_filter(Pages::all(), static fn ($word) => $word->part === $part && array_intersect((array) $word->who, ['visitor', ...$person->roles()]));
    uasort($words, static fn ($a, $b) => $a->order <=> $b->order);
    $groups = [];
    foreach ($words as $name => $word) { $groups[(string) $word->group]['/' . strtr($name, '_', '/')] = $word; }
    return $groups;
};

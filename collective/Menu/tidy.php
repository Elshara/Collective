<?php
namespace Collective;

/**
 * Makes ready what a menu holds: short names become entries, what is not possible here is left out, and lines stand only between two things.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     $title = fn ($one) => is_array($one) ? $one['title'] ?? $one['group'] : $one;
 *     array_map($title, $menu->tidy(['-', 'page:search', null, '-', 'page:manage_roles', '-', 'page:messages', '-']))  →  ['Search', '-', 'Messages']
 *     array_map($title, $menu->tidy([['title' => 'Empty', 'holds' => ['page:manage_roles']], ['group' => 'Look', 'holds' => ['page:search']]]))  →  ['Look']
 */
return function (Menu $menu, array $entries): array {
    $tidy = [];
    foreach ($entries as $entry) {
        if (is_string($entry) && $entry !== '-') { $entry = $menu->entry($entry); }
        if (! $entry || $entry === '-' && (! $tidy || end($tidy) === '-')) { continue; }
        if (isset($entry['branch']) && ! isset($entry['holds']) && empty($entry['isLater'])) { $entry['holds'] = $menu->holds($entry['branch']); }
        elseif (isset($entry['holds'])) { $entry['holds'] = $menu->tidy($entry['holds']); }
        if (isset($entry['holds']) && ! $entry['holds']) { continue; }
        $tidy[] = $entry;
    }
    if ($tidy && end($tidy) === '-') { array_pop($tidy); }
    return $tidy;
};

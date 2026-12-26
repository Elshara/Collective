<?php
namespace Collective;

/**
 * Returns the roles to which permissions can be given: name => title. In a space, only those that make sense there.
 *
 *     array_slice(array_keys(Rule::roles()), 0, 4)  →  ['visitor', 'member', 'moderator', 'administrator']
 *     isset(Rule::roles(true)['administrator'])  →  false
 */
return function (bool $isSpace = false): array {
    $roles = [];
    $words = Roles::all();
    uasort($words, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
    foreach ($words as $name => $role) { if ($name !== 'owner' && ! $role->inner && ! ($isSpace && in_array($name, ['moderator', 'administrator'], true))) { $roles[$name] = $role->called('Many'); } }
    $first = array_intersect_key(['visitor' => 1, 'member' => 1, 'moderator' => 1, 'administrator' => 1], $roles);
    return array_replace($first, array_intersect_key($roles, $first)) + $roles;
};

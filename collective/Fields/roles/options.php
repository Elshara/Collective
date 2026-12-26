<?php
namespace Collective;

/**
 * Returns the roles to choose from.
 *
 *     (new Field('who', ['type' => 'roles']))->options()['member']  →  'Members'
 */
return function (Field $field): array {
    $roles = array_filter(Roles::all(), static fn ($role) => ! $role->inner);
    uasort($roles, static fn ($a, $b) => $a->order <=> $b->order);
    return array_map(static fn ($role) => $role->called('Many'), $roles);
};

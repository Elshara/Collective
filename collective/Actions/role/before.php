<?php
namespace Collective;

/**
 * The roles that the person has now.
 *
 *     Actions::get('role')->before([cora()])['role']  →  'administrator'
 */
return function (array $things): array {
    return $things ? ['role' => $things[0]->role ?: 'member', 'groups' => $things[0]->groups] : [];
};

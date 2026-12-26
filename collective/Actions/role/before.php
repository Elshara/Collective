<?php
namespace Collective;

/**
 * The roles that the person has now.
 *
 *     Actions::get('role')->before([cora()])['role']  →  'administrator'
 */
return function (array $ideas): array {
    return $ideas ? ['role' => $ideas[0]->role ?: 'member', 'groups' => $ideas[0]->groups] : [];
};

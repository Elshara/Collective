<?php
namespace Collective;

/**
 * The general role, and the roles that have been made for this network.
 *
 *     array_keys(Action::fields(Actions::get('role'))['role']->options)  →  ['member', 'moderator', 'administrator']
 */
return function (array $ideas, array $values): array {
    $own = array_filter(Roles::all(), static fn ($role) => (bool) $role->idea);
    return Field::list(['role' => ['type' => 'choice', 'title' => 'Role', 'ask' => 'Which role?', 'required' => true, 'options' => ['member' => 'Member', 'moderator' => 'Moderator, who looks after what others post', 'administrator' => 'Administrator, who manages the network']]]
        + ($own ? ['groups' => ['type' => 'choices', 'title' => 'Other roles', 'options' => array_map(static fn ($role) => $role->called('Many'), $own)]] : []));
};

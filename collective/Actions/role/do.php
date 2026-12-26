<?php
namespace Collective;

/**
 * Gives a person a role.
 *
 *     Action::run('role', ben(), ['role' => 'moderator'], cora());
 *     ben()->rank()  →  ['member', 'moderator']
 *     Action::run('role', ben(), ['role' => 'member'], cora());
 */
return function (Person $idea, array $values, Person $person): void {
    if ($values['role'] === 'administrator' && ! in_array('administrator', $person->rank(), true)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $idea->role = $values['role'] === 'member' ? null : $values['role'];
    if (array_key_exists('groups', $values)) { $idea->groups = $values['groups']; }
};

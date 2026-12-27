<?php
namespace Collective;

/**
 * Gives somebody the role back that they had, if whoever does it may give such a role.
 *
 *     Action::run('role', ben(), ['role' => 'moderator'], olivia()); $row = History::of(['idea' => ben()->id])[0];
 *     History::undo($row['id'], ben())  →  throws
 *     [History::undo($row['id'], cora()), ben()->role]  →  [true, null]
 */
return function (Person $idea, array $row, Person $person): void {
    $role = Actions::get('role');
    if (! $role->fits($idea, $person)) { throw new Problem(t('You are not allowed to do this.'), '', 403); }
    $was = $row['was'];
    $role->do($idea, (array_key_exists('role', $was) ? ['role' => $was['role'] ?? 'member'] : ['role' => $idea->role ?? 'member']) + (array_key_exists('groups', $was) ? ['groups' => $was['groups']] : []), $person);
    $idea->save();
};

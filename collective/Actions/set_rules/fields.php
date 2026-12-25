<?php
namespace Collective;

/**
 * Asks for the permissions of one role, for one kind of content or for all.
 *
 *     (Actions::get('set_rules')->part('fields'))([], ['role' => 'member', 'kind' => 'photo'])['rules']['of']  →  'photo'
 */
return function (array $things, array $values): array {
    return ['rules' => ['type' => 'verdicts', 'title' => 'Permissions', 'role' => (string) ($values['role'] ?? 'member'), 'of' => (string) ($values['kind'] ?? '*'), 'place' => (bool) $things, 'default' => []]];
};

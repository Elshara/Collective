<?php
namespace Collective;

/**
 * Sets a rule of the network, or removes it if the verdict is empty.
 *
 *     Rule::set('moderator', 'delete', 'comment', 'allow');
 *     Rule::says('allow', ['moderator'], 'delete', 'comment')  →  true
 *     Rule::set('moderator', 'delete', 'comment', '');
 *     Rule::says('allow', ['moderator'], 'delete', 'comment')  →  false
 *     Rule::set('moderator', 'delete', 'comment', 'maybe')  →  throws
 */
return function (string $role, string $action, string $kind, string $verdict): void {
    Setting::set('rules', Rule::with(Rule::all(), $role, $action, $kind, $verdict));
};

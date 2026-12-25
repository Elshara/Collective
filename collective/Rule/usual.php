<?php
namespace Collective;

/**
 * Returns whether a role may do something as long as there is no rule about it.
 *
 *     Rule::usual('member', 'like', 'photo')  →  true
 *     Rule::usual('visitor', 'like', 'photo')  →  false
 *     Rule::usual('moderator', 'like')  →  true
 *     Rule::usual('author', 'delete', 'photo')  →  true
 *     Rule::usual('owner', 'pin', '*')  →  true
 */
return function (string $role, string $action, string $kind = '*'): bool {
    $word = Actions::find($action);
    if (! $word) { return false; }
    $who = (array) ($word->only ?? ($kind !== '*' && $kind !== '' ? Kinds::find($kind)?->who[$action] ?? $word->who : $word->who));
    $ranks = ['visitor', 'member', 'moderator', 'administrator', 'owner'];
    $place = array_search($role, $ranks, true);
    // Higher roles have the permissions of the lower ones; everybody with another role is a member
    $has = $place === false ? ['visitor', 'member', $role] : array_slice($ranks, 0, $place + 1);
    if ($role === 'owner' && ! $word->only) { return true; }
    return (bool) array_intersect($who, $has);
};

<?php
namespace Collective;

/**
 * Returns whether there is a rule with the given verdict for one of the roles. "Everyone" includes members, so what is
 * allowed to everyone is allowed to them as well.
 *
 *     $rules = ['member' => ['like' => ['*' => 'allow']], 'visitor' => ['reply' => ['post' => 'allow']], 'friend' => ['*' => ['photo' => 'never']]];
 *     Rule::says('allow', ['member'], 'like', 'post', $rules)  →  true
 *     Rule::says('allow', ['member'], 'reply', 'post', $rules)  →  true
 *     Rule::says('allow', ['member'], 'reply', 'photo', $rules)  →  false
 *     Rule::says('never', ['member', 'friend'], 'like', 'photo', $rules)  →  true
 */
return function (string $verdict, array $roles, string $action, string $kind, ?array $rules = null): bool {
    $rules ??= Rule::all();
    if (! $rules) { return false; }
    if ($verdict === 'allow') { $roles[] = 'visitor'; }
    foreach ($roles as $role) {
        foreach ([$action, '*'] as $a) {
            foreach ($kind === '' ? ['*'] : [$kind, '*'] as $k) { if (($rules[$role][$a][$k] ?? '') === $verdict) { return true; } }
        }
    }
    return false;
};

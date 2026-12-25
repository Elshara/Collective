<?php
namespace Collective;

/**
 * Removes rules that say nothing.
 *
 *     Rule::tidy(['member' => ['like' => ['*' => '', 'post' => 'allow'], 'edit' => ['*' => '']], 'friend' => []])  →  ['member' => ['like' => ['post' => 'allow']]]
 */
return function (array $rules): array {
    foreach ($rules as $role => $actions) {
        foreach ($actions as $action => $kinds) {
            $rules[$role][$action] = array_filter($kinds, static fn ($verdict) => $verdict === 'allow' || $verdict === 'never');
            if (! $rules[$role][$action]) { unset($rules[$role][$action]); }
        }
        if (! $rules[$role]) { unset($rules[$role]); }
    }
    return $rules;
};

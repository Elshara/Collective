<?php
namespace Collective;

/**
 * Returns rules in which one has been set; an empty verdict removes it.
 *
 *     $rules = ['member' => ['pin' => ['*' => 'allow', 'photo' => 'never']]];
 *     Rule::with($rules, 'member', 'like', '*', 'never')  →  ['member' => ['pin' => ['*' => 'allow', 'photo' => 'never'], 'like' => ['*' => 'never']]]
 *     Rule::with($rules, 'member', 'pin', 'photo', '')  →  ['member' => ['pin' => ['*' => 'allow']]]
 *     Rule::with($rules, 'member', 'pin', '*', 'maybe')  →  throws
 */
return function (array $rules, string $role, string $action, string $kind, string $verdict): array {
    if (! in_array($verdict, ['allow', 'never', ''], true)) { throw new \InvalidArgumentException("There is no verdict $verdict"); }
    $rules[$role][$action][$kind === '' ? '*' : $kind] = $verdict;
    return Rule::tidy($rules);
};

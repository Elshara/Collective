<?php
namespace Collective;

/**
 * Returns rules in which those of one role for one kind of content have been replaced.
 *
 *     Rule::with(['member' => ['pin' => ['*' => 'allow', 'photo' => 'never']]], 'member', '*', ['like' => 'never'])  →  ['member' => ['pin' => ['photo' => 'never'], 'like' => ['*' => 'never']]]
 */
return function (array $rules, string $role, string $kind, array $verdicts): array {
    foreach (array_keys($rules[$role] ?? []) as $action) { if (! isset($verdicts[$action])) { unset($rules[$role][$action][$kind]); } }
    foreach ($verdicts as $action => $verdict) { $rules[$role][$action][$kind] = $verdict; }
    return Rule::tidy($rules);
};

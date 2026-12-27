<?php
namespace Collective;

/**
 * What has been decided until now.
 *
 *     Rule::set('member', 'pin', 'photo', 'allow');
 *     Reader::find('Actions/set_rules', 'before')([], ['role' => 'member', 'what' => 'pin', 'kind' => 'photo'])  →  ['verdict' => 'allow']
 *     Reader::find('Actions/set_rules', 'before')([], ['role' => 'member', 'what' => 'pin'])  →  ['verdict' => 'usual']
 */
return function (array $ideas, array $values): array {
    $of = static fn (string $name) => is_string($values[$name] ?? null) ? $values[$name] : '';
    $rules = $ideas ? (array) $ideas[0]->rules : Rule::all();
    return ['verdict' => $rules[$of('role')][$of('what')][$of('kind') ?: '*'] ?? 'usual'];
};

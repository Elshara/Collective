<?php
namespace Collective;

/**
 * Asks for one permission: who, with what, doing what, and what is decided about it.
 *
 *     $fields = (Actions::get('set_rules')->part('fields'))([], ['role' => 'member', 'kind' => 'photo', 'what' => 'like']);
 *     [array_keys($fields), $fields['verdict']->options()['usual']]  →  [['role', 'kind', 'what', 'verdict'], 'As usual: yes']
 *     $fields['verdict']->ask  →  'Members: Like, Photos. What do you decide?'
 */
return function (array $ideas, array $values): array {
    $space = $ideas[0] ?? null;
    $of = static fn (string $name) => is_string($values[$name] ?? null) ? $values[$name] : '';
    $kind = Kinds::exists($of('kind')) ? $of('kind') : '*';
    [$roles, $kinds, $actions] = [Rule::roles($space !== null), Rule::kinds($space), Rule::actions($kind, $space !== null)];
    $action = $actions[$of('what')] ?? null;
    $choice = static fn (string $title, string $ask, array $options, array $more = []) => $more + ['type' => 'choice', 'title' => $title, 'ask' => $ask, 'options' => $options, 'literal' => true, 'required' => true];
    return Field::list([
        'role' => $choice('Who', 'Whom is it about?', $roles, ['why' => 'It holds for all of them, also for those who come later.', 'question' => 'who']),
        'kind' => $choice('With what', 'With what?', $kinds, ['why' => 'Each format can have rules of its own.', 'default' => '*', 'isAsked' => true]),
        'what' => $choice('What', 'What do they want to do?', array_map(static fn ($word) => $word->called('Do'), $actions), ['why' => 'Each thing that can be done is decided by itself.', 'question' => 'why']),
        'verdict' => $choice('Decision', $action && isset($roles[$of('role')]) ? t('{who}: {what}. What do you decide?', ['who' => $roles[$of('role')], 'what' => $action->called('Do') . ($kind === '*' ? '' : ', ' . ($kinds[$kind] ?? $kind))]) : 'What do you decide?',
            ['usual' => $action && Rule::usual($of('role'), $of('what'), $kind) ? t('As usual: yes') : t('As usual: no'), 'allow' => t('Allowed'), 'never' => t('Never')],
            ['why' => 'It holds at once.', 'help' => $action?->about, 'icons' => ['usual' => 'circle-dashed', 'allow' => 'circle-check', 'never' => 'circle-x'], 'isAsked' => true, 'question' => 'why']),
    ]);
};

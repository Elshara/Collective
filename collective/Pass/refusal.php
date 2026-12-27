<?php
namespace Collective;

/**
 * Says why a key may not do an action; nothing if it may. What its person may do is asked besides.
 *
 *     $says = fn ($limits, $name, $values = []) => Pass::opened(Pass::make(ada(), 'x', $limits))->refusal(Actions::get($name), $values);
 *     [$says([], 'like'), $says(['can' => 'all'], 'like')]  →  ['This key may only read.', '']
 *     [$says(['can' => 'some', 'actions' => ['like']], 'like'), $says(['can' => 'some', 'actions' => ['like']], 'delete')]  →  ['', 'This key may not do this: Delete.']
 *     [$says(['can' => 'all', 'kinds' => ['photo']], 'publish', ['kind' => 'photo']), $says(['can' => 'all', 'kinds' => ['photo']], 'publish', ['kind' => 'post'])]  →  ['', 'This key is not made for posts.']
 *     $says(['can' => 'all', 'kinds' => ['photo']], 'configure')  →  'This key is only for certain kinds or spaces, and this concerns more.'
 *
 * What a key has done itself, it can always take back; what its person has done on the page only if it may do everything.
 *
 *     $post = make('post', [], ada()); $step = Action::run('edit', $post, ['title' => 'New'], ada())->step;
 *     [$says(['can' => 'some'], 'undo', ['step' => $step]) !== '', $says(['can' => 'all'], 'undo', ['step' => $step])]  →  [true, '']
 *     $pass = Pass::opened(Pass::make(ada(), 'x', ['can' => 'some'])); $step = Action::run('edit', $post, ['title' => 'Newer'], ada(), $pass->way())->step;
 *     $pass->refusal(Actions::get('undo'), ['step' => $step])  →  ''
 */
return function (Pass $pass, Word $action, array $values = []): string {
    if ($pass->can === 'read') { return t('This key may only read.'); }
    if ($action->name === 'undo') {
        $step = (string) (is_scalar($values['step'] ?? null) ? $values['step'] : '');
        if (! $pass->isLimited() || ! $values) { return ''; }
        $row = $step === '' ? null : History::of([ctype_digit($step) ? 'id' : 'via' => $step], 1)[0] ?? null;
        return $row && $row['person'] === $pass->person && strtok((string) $row['via'], ' ') === $pass->way() ? '' : t('This key can only take back what it has done itself. Say with “step” what that is.');
    }
    if ($pass->can === 'some' && ! in_array($action->name, $pass->actions, true)) { return t('This key may not do this: {action}.', ['action' => $action->called('Do')]); }
    if (($pass->kinds || $pass->places) && $action->on === 'nothing') { return t('This key is only for certain kinds or spaces, and this concerns more.'); }
    $kind = $action->on === 'kind' && $pass->kinds ? (string) (is_scalar($values['kind'] ?? null) ? $values['kind'] : 'post') : '';
    return $kind !== '' && ! in_array($kind, $pass->kinds, true) ? t('This key is not made for {kinds}.', ['kinds' => Kinds::find($kind)?->called('many') ?? $kind]) : '';
};

<?php
namespace Collective;

/**
 * Shows a row for each way in which others can interact with somebody, and who may do it.
 *
 *     $html = (string) (new Field('allows', ['type' => 'allowances']))->input(['write' => 'friends'], 'allows');
 *     [str_contains($html, 'name="allows[write]"'), str_contains($html, '<option value="friends" selected>')]  →  [true, true]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $own = (array) $value;
    $who = ['everyone' => t('Everyone'), 'followers' => t('People who follow me'), 'friends' => t('Friends'), 'nobody' => t('Nobody')];
    $actions = array_filter(Actions::all(), static fn ($action) => $action->choice && (! $field->only || in_array($action->name, (array) $field->only, true)));
    uasort($actions, static fn ($a, $b) => $a->order <=> $b->order);
    return Html::div(['class' => 'pairs-of'], array_map(static fn ($id, $action) => Html::label(['class' => 'pair-row'], Html::span(Icon::show($action->icon), ' ', t((string) $action->title), $action->about ? Html::small(t((string) $action->about), ['class' => 'muted']) : null), Html::select(['name' => "{$name}[$id]"], array_map(static fn ($one, $title) => Html::option($title, ['value' => $one, 'selected' => $one === ($own[$id] ?? 'everyone')]), array_keys($who), $who))), array_keys($actions), $actions));
};

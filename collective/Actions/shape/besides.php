<?php
namespace Collective;

/**
 * The button that takes a format away again, or offers it. A profile cannot be taken away.
 *
 *     $besides = static fn ($kind) => (string) Actions::get('shape')->besides([], ['kind' => $kind]);
 *     [str_contains($besides('photo'), 'value="off"'), str_contains($besides('job'), 'value="on"'), $besides('person'), $besides('')]  →  [true, true, '', '']
 */
return function (array $ideas, array $given): ?Html {
    $kind = Kinds::find(is_string($given['kind'] ?? null) ? $given['kind'] : '');
    if (! $kind || ! in_array($kind->group, ['content', 'moment'], true)) { return null; }
    $isOn = Kind::isOn($kind);
    $send = static fn (string $name, string $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]);
    return Html::form(['method' => 'post', 'action' => '/do/switch_kind', 'data-does' => 'act'], $send('kind', $kind->name), $send('state', $isOn ? 'off' : 'on'), $send('go', $isOn ? '/customize' : "/do/shape?kind=$kind->name"),
        Html::button(Icon::show($isOn ? 'trash' : 'plus'), $isOn ? t('Take this format away') : t('Offer this format'), ['class' => 'plain']));
};

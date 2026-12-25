<?php
namespace Collective;

/**
 * Shows every action with three choices: as usual, always allowed, never. The field says for which role and kind of content
 * ("role", "of", "place").
 *
 *     $html = (string) (new Field('rules', ['type' => 'verdicts', 'role' => 'member', 'of' => 'photo']))->input(['pin' => 'allow'], 'rules');
 *     [str_contains($html, 'name="rules[pin]" value="allow" checked'), str_contains($html, 'name="rules[like]" value="" checked')]  →  [true, true]
 */
return function (Field $field, mixed $value, string $name, array $attributes = []): Html {
    $own = (array) $value;
    $groups = [];
    foreach (Rule::actions((string) $field->of, (bool) $field->place) as $id => $action) { $groups[$action->group][$id] = $action; }
    $radio = static fn (string $id, string $verdict, string $title, string $icon) => Html::label(['class' => "verdict verdict-$verdict", 'title' => $title], Html::input(['type' => 'radio', 'name' => "{$name}[$id]", 'value' => $verdict, 'checked' => ($own[$id] ?? '') === $verdict]), Icon::show($icon), Html::span($title, ['class' => 'verdict-text']));
    return Html::div(['class' => 'verdicts'], array_map(static function ($group, $actions) use ($field, $radio, $own) {
        return Html::section(Html::h3(t(Rule::group((string) $group))), Html::ul(array_map(static function ($id, $action) use ($field, $radio, $own) {
            $usual = Rule::usual((string) $field->role, $id, (string) $field->of);
            return Html::li(['class' => isset($own[$id]) && $own[$id] !== '' ? 'is-changed' : null], Html::div(['class' => 'grow'], Html::b(t((string) $action->title)), $action->about ? Html::small(t((string) $action->about), ['class' => 'muted']) : null),
                Html::div(['class' => 'verdict-row', 'role' => 'radiogroup', 'aria-label' => t((string) $action->title)], $radio($id, '', $usual ? t('As usual: yes') : t('As usual: no'), $usual ? 'check' : 'minus'), $radio($id, 'allow', t('Allowed'), 'circle-check'), $radio($id, 'never', t('Never'), 'circle-x')));
        }, array_keys($actions), $actions)));
    }, array_keys($groups), $groups));
};

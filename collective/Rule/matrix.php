<?php
namespace Collective;

/**
 * Shows who may do what at a glance: actions below each other, roles next to each other. A click on a role leads to its
 * permissions.
 *
 *     $html = (string) Rule::matrix(['member' => ['pin' => ['*' => 'allow']]], 'photo', '/manage/rules');
 *     [str_contains($html, 'href="/manage/rules/member?kind=photo"'), str_contains($html, 'class="check is-changed"')]  →  [true, true]
 */
return function (array $rules, string $kind, string $address, bool $isSpace = false): Html {
    $roles = Rule::roles($isSpace);
    $groups = [];
    foreach (Rule::actions($kind, $isSpace) as $name => $action) { $groups[$action->group][$name] = $action; }
    $link = static fn (string $role) => "$address/$role" . (in_array($kind, ['', '*'], true) ? '' : "?kind=$kind");
    return Html::div(['class' => 'sheet matrix'], Html::table(Html::thead(Html::tr(Html::th(t('What'), ['scope' => 'col']), array_map(static fn ($role, $title) => Html::th(Html::a($title, ['href' => $link($role)]), ['scope' => 'col', 'class' => 'check']), array_keys($roles), $roles))),
        array_map(static fn ($group, $actions) => Html::tbody(Html::tr(Html::th(t(Rule::group((string) $group)), ['scope' => 'rowgroup', 'colspan' => count($roles) + 1, 'class' => 'matrix-group'])), array_map(static fn ($name, $action) => Html::tr(Html::th(t((string) $action->title), ['scope' => 'row']), array_map(static function ($role) use ($name, $kind, $rules) {
            $never = Rule::says('never', [$role], $name, $kind === '*' ? '' : $kind, $rules);
            $allow = ! $never && isset($rules[$role]) && Rule::says('allow', [$role], $name, $kind === '*' ? '' : $kind, [$role => $rules[$role]]);
            $may = ! $never && ($allow || Rule::usual($role, $name, $kind));
            return Html::td(['class' => ['check', $never || $allow ? 'is-changed' : '']], Icon::show($may ? 'check' : ($never ? 'close' : 'minus'), $may ? t('yes') : ($never ? t('never') : t('no'))));
        }, array_keys($roles))), array_keys($actions), $actions)), array_keys($groups), $groups)));
};

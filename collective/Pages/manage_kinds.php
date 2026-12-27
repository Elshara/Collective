<?php
namespace Collective;

return ['title' => 'Formats', 'about' => 'What people can add here. Whatever is ready-made can be switched on, and changed like your own', 'icon' => 'shapes', 'who' => ['administrator'], 'part' => 'manage', 'level' => 'interactions', 'group' => 'How it works', 'order' => 30, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('The network')];
    $page->buttons = [Html::a(['href' => '/do/shape', 'class' => 'button main-button'], Icon::show('plus'), t('A new format'))];
    $counts = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state = \'public\' GROUP BY kind');
    $switches = (array) Setting::get('kinds', []);
    $groups = ['content' => [], 'moment' => [], 'people' => [], 'inner' => []];
    foreach (Kinds::all() as $name => $kind) { if (isset($groups[$kind->group])) { $groups[$kind->group][$name] = $kind; } }
    $titles = ['content' => t('Content'), 'moment' => t('For a short time'), 'people' => t('People and spaces'), 'inner' => t('Inside other ideas')];
    return Html::join(array_map(static function ($group, $kinds) use ($titles, $counts, $switches) {
        uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
        return Html::section(['class' => 'card'], Html::h2($titles[$group]), Html::ul(['class' => 'lines'], array_map(static function ($name, $kind) use ($group, $counts, $switches) {
            $isOn = (bool) ($switches[$name] ?? $kind->on);
            $maySwitch = in_array($group, ['content', 'moment'], true);
            return Html::li(['class' => ['line', $maySwitch && ! $isOn ? 'is-off' : '']], Icon::show($kind->icon), Html::div(['class' => 'grow'], Html::b($kind->called('Many')), Html::div(Kind::about($kind, 160), ['class' => 'muted small'])),
                isset($counts[$name]) ? Html::a(Text::number((int) $counts[$name]), ['href' => "/manage/content?kinds=$name", 'class' => 'muted', 'aria-label' => $kind->called('count', ['n' => (int) $counts[$name]])]) : null,
                Html::a(t('Change'), ['href' => ($group === 'inner' ? '/do/change_kind' : '/do/shape') . "?kind=$name", 'class' => 'button small-button', 'aria-label' => t('Change {kind}', ['kind' => $kind->called('many')])]),
                $maySwitch ? Html::form(['method' => 'post', 'action' => '/do/switch_kind', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'kind', 'value' => $name]), Html::input(['type' => 'hidden', 'name' => 'state', 'value' => $isOn ? 'off' : 'on']), Html::button(Html::span(['class' => 'knob', 'aria-hidden' => 'true']), Html::span($isOn ? t('On') : t('Off')), ['class' => 'switch', 'aria-pressed' => $isOn ? 'true' : 'false', 'aria-label' => $kind->called('Many')])) : null);
        }, array_keys($kinds), $kinds)));
    }, array_keys(array_filter($groups)), array_filter($groups)));
}];

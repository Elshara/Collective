<?php
namespace Collective;

return ['title' => 'Kinds of content', 'about' => 'What people can post, with which fields. Switch kinds on and off, change them, make your own', 'icon' => 'shapes', 'who' => ['administrator'], 'part' => 'manage', 'group' => 'How it works', 'order' => 30, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage' => t('Manage')];
    $page->buttons = [Html::a(['href' => '/do/publish?kind=kind', 'class' => 'button main-button'], Icon::show('plus'), t('New kind'))];
    $counts = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state = \'public\' GROUP BY kind');
    $switches = (array) Setting::get('kinds', []);
    $changed = [];
    foreach (Find::kind('kind', ['states' => ['public', 'hidden']])->ideas(500) as $idea) { $changed[$idea->name] = $idea; }
    $groups = ['content' => [], 'moment' => [], 'people' => [], 'inner' => []];
    foreach (Kinds::all() as $name => $kind) { if (isset($groups[$kind->group])) { $groups[$kind->group][$name] = $kind; } }
    $titles = ['content' => t('Content'), 'moment' => t('For a short time'), 'people' => t('People and spaces'), 'inner' => t('Inside other ideas')];
    return Html::join(array_map(static function ($group, $kinds) use ($titles, $counts, $switches, $changed) {
        uasort($kinds, static fn ($a, $b) => $a->order <=> $b->order);
        return Html::section(['class' => 'card'], Html::h2($titles[$group]), Html::ul(['class' => 'lines'], array_map(static function ($name, $kind) use ($group, $counts, $switches, $changed) {
            $isOn = (bool) ($switches[$name] ?? $kind->on);
            $maySwitch = in_array($group, ['content', 'moment'], true);
            return Html::li(['class' => ['line', $maySwitch && ! $isOn ? 'is-off' : '']], Icon::show($kind->icon), Html::div(['class' => 'grow'], Html::b($kind->called('Many')), Html::div($kind->about ? t((string) $kind->about) : '', ['class' => 'muted small'])),
                isset($counts[$name]) ? Html::a(Text::number((int) $counts[$name]), ['href' => "/manage/content?kinds=$name", 'class' => 'muted', 'aria-label' => $kind->called('count', ['n' => (int) $counts[$name]])]) : null,
                Html::a(t('Fields'), ['href' => isset($changed[$name]) ? "/do/edit?about={$changed[$name]->id}" : "/do/change_kind?kind=$name", 'class' => 'button small-button', 'aria-label' => t('Fields of {kind}', ['kind' => $kind->called('many')])]),
                $maySwitch ? Html::form(['method' => 'post', 'action' => '/do/switch_kind', 'data-does' => 'act'], Html::input(['type' => 'hidden', 'name' => 'kind', 'value' => $name]), Html::input(['type' => 'hidden', 'name' => 'state', 'value' => $isOn ? 'off' : 'on']), Html::button(Html::span(['class' => 'knob', 'aria-hidden' => 'true']), Html::span($isOn ? t('On') : t('Off')), ['class' => 'switch', 'aria-pressed' => $isOn ? 'true' : 'false', 'aria-label' => $kind->called('Many')])) : null);
        }, array_keys($kinds), $kinds)));
    }, array_keys(array_filter($groups)), array_filter($groups)));
}];

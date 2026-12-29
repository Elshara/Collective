<?php
namespace Collective;

/** All formats: those in use first, then what the owner has taken away. What is ready-made, and what the program needs for itself, is folded. */
return ['title' => 'Formats', 'about' => 'What people can add here', 'menu' => 'format', 'icon' => 'shapes', 'doors' => ['' => ['Formats that came with the program', 'library']], 'who' => ['administrator'], 'part' => 'manage', 'group' => 'How it works', 'order' => 30, 'show' => static function (Page $page): Html {
    $page->isIndexed = false;
    $page->trail = ['/manage/overview' => t('The network')];
    $page->buttons = [Html::a(['href' => '/do/shape', 'class' => 'button main-button'], Icon::show('plus'), t('A new format'))];
    $counts = Db::pairs('SELECT kind, COUNT(*) FROM {idea} WHERE state = \'public\' GROUP BY kind');
    $isOffered = Kind::isFormat(...);
    $lines = static function (array $kinds, string $go = '/manage/kinds') use ($counts, $isOffered): Html {
        uasort($kinds, static fn ($a, $b) => [$a->order, $a->name] <=> [$b->order, $b->name]);
        $send = static fn (string $name, string $value) => Html::input(['type' => 'hidden', 'name' => $name, 'value' => $value]);
        return Html::ul(['class' => 'lines'], array_map(static function (Word $kind) use ($counts, $isOffered, $send, $go) {
            $isOn = Kind::isOn($kind);
            $n = (int) ($counts[$kind->name] ?? 0);
            return Html::li(['class' => ['line', $isOffered($kind) && ! $isOn ? 'is-off' : '']], Icon::show($kind->icon), Html::div(['class' => 'grow'], Html::b($kind->called('Many')), Html::div(Kind::about($kind, 160), ['class' => 'muted small'])),
                $n ? Html::a(Text::number($n), ['href' => "/manage/content?kinds=$kind->name", 'class' => 'muted', 'aria-label' => $kind->called('count', ['n' => $n])]) : null,
                Html::a(t('Change'), ['href' => "/do/shape?kind=$kind->name", 'class' => 'button small-button', 'aria-label' => t('Change {kind}', ['kind' => $kind->called('many')])]),
                $isOffered($kind) ? Html::form(['method' => 'post', 'action' => '/do/switch_kind', 'data-does' => 'act'], $send('kind', $kind->name), $send('state', $isOn ? 'off' : 'on'), $send('go', $go),
                    Html::button(Html::span(['class' => 'knob', 'aria-hidden' => 'true']), Html::span($isOn ? t('On') : t('Off')), ['class' => 'switch', 'aria-pressed' => $isOn ? 'true' : 'false', 'aria-label' => $kind->called('Many')])) : null);
        }, array_values($kinds)));
    };
    $used = array_filter(Kinds::all(), static fn ($kind) => Kind::isOn($kind));
    $taken = array_filter(Kinds::all(), static fn ($kind) => $isOffered($kind) && $kind->idea && ! Kind::isOn($kind));
    $ready = Kind::library();
    $others = array_filter(Kinds::all(), static fn ($kind) => in_array($kind->group, ['people', 'inner'], true));
    return Html::join([
        Html::section(['class' => 'card'], Html::h2(t('In use')), $used ? $lines($used) : Html::p(t('Nothing yet. What people can add here is what you make.'))),
        $taken ? Html::section(['class' => 'card'], Html::h2(t('Taken away')), $lines($taken)) : null,
        $ready ? Html::details(['class' => 'more', 'id' => 'ready', 'open' => isset($_GET['ready'])], Html::summary(t('Ready-made formats')), $lines($ready, '/manage/kinds?ready=1')) : null,
        Html::details(['class' => 'more'], Html::summary(t('People, spaces, and what stands inside other ideas')), $lines($others)),
    ]);
}];

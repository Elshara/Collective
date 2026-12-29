<?php
namespace Collective;

/**
 * Makes the menus as a page: lists that can be folded and unfolded, with what each entry is good for. It works without scripts, by touch, and wherever nothing can
 * be pulled down.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     $html = (string) $menu->tree($menu->tidy(['page:search', ['title' => 'New', 'holds' => ['add:event']]]));
 *     [substr_count($html, '<details'), str_contains($html, 'href="/search"'), str_contains($html, 'href="/do/publish?kind=event"')]  →  [1, true, true]
 */
return function (Menu $menu, array $entries, bool $isOpen = false): Html {
    $one = static function (array|string $entry) use (&$one, $menu, $isOpen): ?Html {
        if ($entry === '-') { return null; }
        if (isset($entry['group'])) { return Html::li(['class' => 'tree-group'], Html::span($entry['group'], ['class' => 'group-title']), Html::ul(array_map($one, $entry['holds']))); }
        $state = isset($entry['isNow']) || isset($entry['isOn']) ? (($entry['isNow'] ?? $entry['isOn']) ? 'check' : 'none') : '';
        $says = array_filter([empty($entry['isHere']) ? '' : t('you see it now'), $state === 'check' ? t('as it is now') : '', $entry['says'] ?? '']);
        $inside = [($icon = $state === '' ? $entry['icon'] ?? '' : ($state === 'check' ? 'check' : '')) === '' ? Html::span('', ['class' => 'icon']) : Icon::show($icon), Html::span(Html::b(Menu::says($entry)),
            ($entry['is'] ?? '') === '' ? null : [Html::span(':', ['class' => 'only-heard']), ' ', Html::span($entry['is'], ['class' => 'pull-is'])], $says ? [' ', Html::small(implode(' · ', $says))] : null), isset($entry['keys']) ? Html::kbd($entry['keys'], ['aria-hidden' => 'true']) : null];
        if (isset($entry['holds'])) { return Html::li(Html::details(['open' => $isOpen], Html::summary(['class' => 'way', 'data-key' => $menu->key($entry) ?: null], $inside), $menu->tree($entry['holds']))); }
        if (isset($entry['branch'])) { return Html::li(Html::a(['href' => $menu->address($entry['branch']), 'class' => 'way', 'data-does' => 'ask', 'data-key' => $menu->key($entry) ?: null], $inside)); }
        return Html::li($menu->choice($entry, $inside, ['class' => ['way', empty($entry['isDangerous']) ? '' : 'danger'], 'data-key' => $menu->key($entry) ?: null, 'aria-pressed' => isset($entry['isOn']) ? ($entry['isOn'] ? 'true' : 'false') : null]));
    };
    return Html::ul(['class' => 'menu-tree'], array_map($one, $entries));
};

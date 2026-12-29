<?php
namespace Collective;

/**
 * Makes the menus as a page: lists that can be folded and unfolded, with the name of each function and nothing else. It works without scripts, by touch, and wherever
 * nothing can be pulled down.
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     $html = (string) $menu->tree($menu->tidy(['page:search', ['title' => 'New', 'holds' => ['add:event']]]));
 *     [substr_count($html, '<details'), str_contains($html, 'href="/search"'), str_contains($html, 'href="/do/publish?kind=event"'), str_contains($html, 'Everything that there is')]  →  [1, true, true, false]
 *
 * On the page of one menu, each entry has a place that links can lead to (see anchor()).
 *
 *     str_contains($menu->tree([$menu->entry('add:event')], true), '<li id="at-add-event">')  →  true
 *
 * What only keeps others together has it inside, so a browser unfolds it for whoever is led there.
 *
 *     str_contains($menu->tree([['title' => 'To talk', 'holds' => $menu->tidy(['page:search'])]], true), '</summary><ul class="menu-tree" id="at-To-talk">')  →  true
 *
 * What has been found says where it stands.
 *
 *     str_contains($menu->tree([$menu->entry('page:search') + ['told' => 'File › Open']]), '<small>File › Open</small>')  →  true
 */
return function (Menu $menu, array $entries, bool $hasPlaces = false, ?string $place = null): Html {
    $one = static function (array|string $entry) use ($menu, $hasPlaces): ?Html {
        if ($entry === '-') { return null; }
        $isOn = $entry['isNow'] ?? $entry['isOn'] ?? null;
        $icon = $isOn === null ? (string) ($entry['icon'] ?? '') : ($isOn ? 'check' : '');
        $told = (string) ($entry['told'] ?? (empty($entry['isOff']) ? '' : $entry['says'] ?? ''));
        $inside = [$icon === '' ? Html::span('', ['class' => 'icon']) : Icon::show($icon),
            Html::span(Html::b(Menu::says($entry)), ! empty($entry['isNow']) ? Html::span([', ', t('as it is now')], ['class' => 'only-heard']) : null, $told === '' ? null : [' ', Html::small($told)]), Menu::waits($entry),
            isset($entry['keys']) ? Html::kbd($entry['keys'], ['aria-hidden' => 'true']) : null];
        $key = $menu->key($entry) ?: null;
        $li = static fn (...$inside) => Html::li(['id' => $key && $hasPlaces ? Menu::anchor($key) : null], ...$inside);
        if (isset($entry['holds'])) { return $li(Html::details(Html::summary(['class' => 'way', 'data-key' => $key], $inside), $menu->tree($entry['holds'], $hasPlaces, $key || ! $hasPlaces ? null : Menu::anchor(Menu::says($entry))))); }
        if (isset($entry['branch'])) { return $li(Html::a(['href' => $entry['address'], 'class' => 'way', 'data-does' => 'ask', 'data-key' => $key], $inside)); }
        return $li($menu->choice($entry, $inside, ['class' => ['way', empty($entry['isDangerous']) ? '' : 'danger'], 'data-key' => $key, 'aria-current' => empty($entry['isHere']) ? null : 'page', 'aria-pressed' => isset($entry['isOn']) ? ($entry['isOn'] ? 'true' : 'false') : null]));
    };
    return Html::ul(['class' => 'menu-tree', 'id' => $place], array_map($one, $entries));
};

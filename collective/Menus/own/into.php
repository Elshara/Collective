<?php
namespace Collective;

/**
 * Where one function can be put, or the page and the idea that are open: each toolbar that the person may change, with a tick if it stands there already, and a new one.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $of = static function (string $what) { $menu = Menu::at('/'); $menu->what = $what; return $menu->holds('own/into'); };
 *     $list = $of('page:search');
 *     [array_column($list, 'title'), $list[1]['isOn'], $of('page:home')[1]['isOn'], $of('rubbish')]  →  [['The local menu', 'Mine', 'A new one'], true, false, []]
 */
return function (Menu $menu): array {
    $what = $menu->what ?: $menu->thing();
    if (! $menu->person->id || $what === '' || $menu->means($what) === null) { return []; }
    $rows = static fn (Idea $toolbar) => array_column(array_filter((array) $toolbar->entries, 'is_array'), 'what');
    $mine = array_filter(Toolbar::mine($menu->person), static fn ($one) => $what !== "menu:own/menu/$one->id"); // nothing stands in itself
    $into = array_map(static fn ($one) => ['title' => $one->headline(60), 'icon' => (string) ($one->icon ?: 'panel-top'), 'key' => '', 'isOn' => in_array($what, $rows($one), true), 'address' => '/do/put_in', 'sends' => ['about' => $one->id, 'what' => $what]], array_values($mine));
    // The local menu takes everything with one press, also before somebody has begun one of their own
    $isBegun = (bool) array_filter($mine, static fn ($one) => $one->stands === 'local' && $one->person === $menu->person->id && ! $one->kinds);
    if (! $isBegun && $menu->person->may('put_at_hand')) { array_unshift($into, ['title' => t('The local menu'), 'icon' => 'mouse-pointer', 'key' => '', 'isOn' => false, 'address' => '/do/put_at_hand', 'sends' => ['what' => $what]]); }
    $new = $menu->person->may('publish', 'toolbar') ? ['title' => t('A new one'), 'icon' => 'plus', 'key' => '', 'address' => '/do/publish?' . http_build_query(['kind' => 'toolbar', 'entries' => [['what' => $what]]], '', '&', PHP_QUERY_RFC3986), 'asks' => true] : null;
    return [...$into, $new];
};

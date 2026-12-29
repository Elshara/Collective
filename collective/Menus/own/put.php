<?php
namespace Collective;

/**
 * Where one function can be put: each toolbar that the person may change, with a tick if it stands there already, and a new one. It opens with the right button of the
 * mouse, or the key for menus, on a function in a menu or in a toolbar.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $of = static function (string $what, int $in = 0) { $menu = Menu::at('/'); [$menu->what, $menu->in] = [$what, $in]; return $menu->holds('own/put'); };
 *     $list = $of('page:search')[0]['holds'];
 *     [array_column($list, 'title'), $list[0]['isOn'], $of('page:home')[0]['holds'][0]['isOn'], $of('rubbish')]  →  [['Mine', 'A new one'], true, false, []]
 *     array_column($of('page:search', $toolbar->id)[1]['holds'], 'title')  →  ['Change “Mine”', 'Put away']
 */
return function (Menu $menu): array {
    $title = $menu->person->id && $menu->what !== '' ? $menu->means($menu->what) : null;
    if ($title === null) { return []; }
    $rows = static fn (Idea $toolbar) => array_column(array_filter((array) $toolbar->entries, 'is_array'), 'what');
    $mine = array_filter(Toolbar::mine($menu->person), static fn ($one) => $menu->what !== "menu:own/menu/$one->id"); // nothing stands in itself
    $into = array_map(static fn ($one) => ['title' => $one->headline(60), 'icon' => (string) ($one->icon ?: 'panel-top'), 'isOn' => in_array($menu->what, $rows($one), true), 'address' => '/do/put_in', 'sends' => ['about' => $one->id, 'what' => $menu->what]], array_values($mine));
    $new = $menu->person->may('publish', 'toolbar') ? ['title' => t('A new one'), 'icon' => 'plus', 'address' => '/do/publish?' . http_build_query(['kind' => 'toolbar', 'entries' => [['what' => $menu->what]]], '', '&', PHP_QUERY_RFC3986), 'asks' => true] : null;
    // The title of a menu of one's own stands for that toolbar itself
    $toolbar = ($in = preg_match('~^menu:own/menu/(\d+)$~D', $menu->what, $found) ? (int) $found[1] : $menu->in) ? Idea::get($in) : null;
    if ($toolbar?->kind !== 'toolbar' || ! $menu->person->sees($toolbar)) { $toolbar = null; }
    return [['group' => t('“{title}” stands in', ['title' => $title]), 'holds' => [...$into, $new]],
        $toolbar ? ['group' => t('This toolbar'), 'holds' => [['isLater' => true] + (array) $menu->entry("menu:own/change/$toolbar->id"), $menu->entry("deed:put_away?about=$toolbar->id")]] : null];
};

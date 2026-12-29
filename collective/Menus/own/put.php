<?php
namespace Collective;

/**
 * What can be done with a function itself: read what it does, and put it where it is at hand. It opens with the key for menus, or the right button of the mouse, on
 * a function in a menu or in a toolbar.
 *
 *     Person::current(ada());
 *     $toolbar = make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $of = static function (string $what, int $in = 0) { $menu = Menu::at('/'); [$menu->what, $menu->in] = [$what, $in]; return $menu->holds('own/put'); };
 *     [array_column($of('page:search'), 'title'), $of('rubbish')]  →  [['What it does', 'Put it into a toolbar'], []]
 *     array_column($of('page:search', $toolbar->id)[2]['holds'], 'title')  →  ['Change “Mine”', 'Put away']
 *
 * A page, a list or a button that somebody has built says here in which menu it stands.
 *
 *     Person::current(olivia()); $page = make('page', ['title' => 'Rules'], olivia());
 *     [$last] = array_slice($of("idea:$page->id"), -1);
 *     [$last['title'], $last['is']]  →  ['In which menu it stands', 'Where it belongs by what it does']
 */
return function (Menu $menu): array {
    $what = $menu->what;
    if (! $menu->person->id || $what === '' || $menu->means($what) === null) { return []; }
    // The title of a menu of one's own stands for that toolbar itself
    $toolbar = ($in = preg_match('~^menu:own/menu/(\d+)$~D', $what, $found) ? (int) $found[1] : $menu->in) ? Idea::get($in) : null;
    if ($toolbar?->kind !== 'toolbar' || ! $menu->person->sees($toolbar)) { $toolbar = null; }
    $built = preg_match('/^idea:(\d+)$/D', $what, $found) && isset(Field::all((string) ($one = Idea::get((int) $found[1]))?->kind)['menu']) ? $menu->entry("deed:edit?step=menu&about=$one->id", ['title' => t('In which menu it stands')]) : null;
    return [
        ['title' => t('What it does'), 'icon' => 'info', 'key' => '', 'address' => '/function?' . http_build_query(array_filter(['what' => $what, 'about' => $menu->part?->id, 'of' => $menu->of]), '', '&', PHP_QUERY_RFC3986), 'asks' => true],
        ['title' => t('Put it into a toolbar'), 'icon' => 'panel-top', 'key' => '', 'holds' => $menu->holds('own/into')],
        $toolbar ? ['title' => t('This toolbar'), 'icon' => 'panel-top', 'key' => '', 'holds' => [['isLater' => true] + (array) $menu->entry("menu:own/change/$toolbar->id"), $menu->entry("deed:put_away?about=$toolbar->id")]] : null,
        $built,
    ];
};

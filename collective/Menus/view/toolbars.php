<?php
namespace Collective;

/**
 * The toolbars that stand on every page, each with a tick: taking it away puts the toolbar away, for oneself alone. Those that one may change can be changed here, and
 * new ones are put together.
 *
 *     Person::current(ada());
 *     make('toolbar', ['title' => 'Mine', 'stands' => 'top', 'entries' => [['what' => 'page:search']]], ada());
 *     $of = static fn () => array_filter(Menu::at('/')->holds('view/toolbars'), 'is_array');
 *     [array_column($of(), 'title'), current($of())['isOn']]  →  [['Mine', 'Change “Mine”', 'New toolbar', 'Put together the menu at the top'], true]
 */
return function (Menu $menu): array {
    $person = $menu->person;
    if (! $person->id) { return []; }
    $menu->toolbars ??= Toolbar::all($person);
    $away = array_flip(Link::targets($person->id, 'puts_away'));
    $shown = array_values(array_filter($menu->toolbars, static fn ($one) => $one->stands !== 'inside'));
    $mayMake = $person->may('publish', 'toolbar');
    $isBar = array_filter($menu->toolbars, static fn ($one) => $one->stands === 'bar' && $one->person === $person->id);
    return [
        ...array_map(static fn ($one) => ['title' => $one->headline(60), 'icon' => (string) ($one->icon ?: 'panel-top'), 'isOn' => ! isset($away[$one->id]), 'says' => $one->person === $person->id ? '' : t('put together for everybody'), 'address' => '/do/put_away', 'sends' => ['about' => $one->id]], $shown),
        '-', ...array_map(static fn ($one) => ['isLater' => true] + (array) $menu->entry("menu:own/change/$one->id"), array_values(array_filter($menu->toolbars, static fn ($one) => $person->may('edit', $one)))),
        '-', $mayMake ? $menu->entry('add:toolbar', ['title' => t('New toolbar'), 'icon' => 'plus', 'says' => t('a row on every page, or a menu of your own')]) : null,
        $mayMake && ! $isBar ? $menu->entry('add:toolbar?stands=bar', ['title' => t('Put together the menu at the top'), 'icon' => 'app-window', 'says' => t('it begins with what stands there now')]) : null,
    ];
};

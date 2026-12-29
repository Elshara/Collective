<?php
namespace Collective;

/**
 * Returns all menus, and the parts of them that open by themselves, as entries: each of them can stand in a toolbar as a whole.
 *
 *     Person::current(ada());
 *     $all = array_column(Menu::at('/')->branches(), 'title', 'key');
 *     [$all['menu:file'], $all['menu:file/new'], isset($all['menu:format']), isset($all['menu:one'])]  →  ['File', 'New', false, true]
 */
return function (Menu $menu): array {
    $all = [];
    foreach ($menu->titles(true) as $name => $title) {
        if ($name !== 'own') { $all["menu:$name"] = []; }
        foreach ((array) Menus::get($name)->doors as $part => $door) { if (is_array($door)) { $all["menu:$name/$part"] = [$title]; } }
    }
    foreach ($menu->toolbars ??= Toolbar::all($menu->person) as $own) { $all["menu:own/menu/$own->id"] = [t('Your own')]; }
    $entries = array_map(static fn ($what, $way) => ($entry = $menu->entry($what)) ? $entry + ['way' => [t('Menu'), ...$way]] : null, array_keys($all), $all);
    return array_values(array_filter($entries));
};

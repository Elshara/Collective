<?php
namespace Collective;

/**
 * Returns all menus, and the parts of them that open by themselves, as entries: each of them can stand in a toolbar as a whole.
 *
 *     Person::current(ada());
 *     $all = array_column(Menu::at('/')->branches(), 'title', 'key');
 *     [$all['menu:file'], $all['menu:file/new'], $all['menu:local/act'], $all['menu:build/things/toolbar'], isset($all['menu:build/formats'])]  →  ['File', 'New', 'Actions', 'Toolbars', false]
 */
return function (Menu $menu): array {
    $all = [];
    foreach (array_diff_key($menu->titles(true), ['own' => 0]) as $name => $title) {
        $all["menu:$name"] = [];
        foreach (array_filter((array) Menus::get($name)->doors, 'is_array') as $part => $door) { $all["menu:$name/$part"] = [$title]; }
        foreach ($menu->holds($name) as $one) { if (is_array($one) && isset($one['branch'])) { $all["menu:$one[branch]"] ??= [$title]; } }
    }
    foreach ($menu->toolbars ??= Toolbar::all($menu->person) as $own) { $all["menu:own/menu/$own->id"] = [t('Your own')]; }
    // What is about the thing that one is on is offered as well where nothing is open; what somebody may never do is not
    $isMeant = static fn (string $what): bool => str_starts_with($what, 'menu:local') || ! str_contains($what, '/') || $menu->isThere(substr($what, 5));
    $entries = array_map(static fn ($what, $way) => $isMeant($what) && ($entry = $menu->entry($what)) ? $entry + ['way' => [t('Menu'), ...$way]] : null, array_keys($all), $all);
    return array_values(array_filter($entries));
};

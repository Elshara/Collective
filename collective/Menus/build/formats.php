<?php
namespace Collective;

/**
 * What people can add: a new format, and each that there is, with everything that can be set about it. The one that is open comes first.
 *
 *     Person::current(olivia());
 *     $all = array_values(array_filter(Menu::at('/events')->holds('build/formats'), 'is_array'));
 *     [$all[0]['title'], $all[1]['title'], in_array('Profiles', array_column($all, 'title'), true)]  →  ['New format', 'Events', true]
 *     Person::current(ada());
 *     Menu::at('/events')->holds('build/formats')  →  []
 */
return function (Menu $menu): array {
    if (! $menu->person->may('shape')) { return []; }
    $formats = Kind::offered() + ['person' => Kinds::get('person')];
    $first = (string) $menu->kind()?->name;
    if (isset($formats[$first])) { $formats = [$first => $formats[$first]] + $formats; }
    return [
        $menu->entry('do:shape', ['title' => t('New format'), 'icon' => 'plus']),
        '-', ...array_map(static fn ($name) => $menu->entry("menu:build/format/$name", ['isLater' => true]), array_keys($formats)),
        '-', ...$menu->pages('build/formats'),
    ];
};

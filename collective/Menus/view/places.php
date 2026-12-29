<?php
namespace Collective;

/**
 * Every place where there is something to see: pages, lists, formats and spaces. What is empty is not there.
 *
 *     make('photo', ['title' => 'Roses'], ada());
 *     Person::current(ben());
 *     array_column(Menu::at('/photos')->holds('view/places'), 'isHere', 'title')  →  ['Photos' => true, 'People' => false]
 */
return function (Menu $menu): array {
    $places = array_map(static fn ($one) => ['title' => $one['title'], 'icon' => $one['icon'], 'says' => $one['says'] ?? '', 'address' => $one['address'], 'isHere' => $menu->of === $one['address']], View::places());
    $people = $menu->entry('kind:person');
    return [...$places, in_array($people['address'] ?? '', array_column($places, 'address'), true) ? null : $people];
};

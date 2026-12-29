<?php
namespace Collective;

/**
 * Where one can go: the first page, one's own, those that somebody has built, and the spaces to which one belongs.
 *
 *     $rules = make('page', ['title' => 'Rules'], olivia());
 *     Person::current(ada());
 *     array_column(Menu::at('/')->holds('view/places'), 'title')  →  ['First page', 'My page', 'Rules']
 *     array_column(array_filter(Menu::at($rules->url())->holds('view/places'), fn ($one) => ! empty($one['isHere'])), 'title')  →  ['Rules']
 *     Person::current(Person::guest());
 *     array_column(Menu::at('/')->holds('view/places'), 'title')  →  ['First page', 'Rules']
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $space = Kinds::get('space');
    $joined = $person->id && Kind::isOn($space) && $person->may('see', 'space') ? Find::kind('space', ['where' => [['id', 'joined']], 'sort' => 'active'], $person)->ideas(12) : [];
    // What somebody has put at hand is one press away
    $kept = array_map(static fn ($one) => ['title' => $one['title'], 'icon' => $one['icon'] ?? 'bookmark', 'address' => $one['address'], 'isHere' => $menu->of === $one['address']], array_values((array) $person->shortcuts));
    return [
        $menu->entry('page:home', ['title' => t('First page'), 'icon' => 'home']),
        $person->id ? $menu->entry("idea:$person->id", ['title' => t('My page'), 'icon' => 'user']) : null,
        ...$menu->built('view/places'),
        '-', ...array_map(static fn ($one) => "idea:$one->id", array_values($joined)),
        '-', ...$kept,
    ];
};

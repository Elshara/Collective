<?php
namespace Collective;

/**
 * Every role that somebody has made for this network, and one more.
 *
 *     $role = make('role', ['title' => 'Gardener', 'text' => ''], olivia());
 *     Person::current(olivia());
 *     array_column(array_filter(Menu::at('/')->holds('people/roles'), 'is_array'), 'title')  →  ['Gardener', 'New role']
 */
return function (Menu $menu): array {
    $person = $menu->person;
    if (! $person->may('publish', 'role')) { return []; }
    $roles = Find::kind('role', ['states' => ['public', 'draft'], 'sort' => 'title'], $person)->ideas(60);
    return [
        ...array_map(static fn ($role) => ['title' => $role->headline(60), 'icon' => (string) ($role->icon ?: 'award'), 'address' => "/do/edit?about=$role->id", 'asks' => true], array_values(array_filter($roles, static fn ($role) => $person->may('edit', $role)))),
        '-', $menu->entry('add:role', ['title' => t('New role'), 'icon' => 'plus']),
    ];
};

<?php
namespace Collective;

/**
 * Returns the buttons that somebody has built for what is open, as entries: they do the same here as where they stand.
 *
 *     make('action', ['title' => 'Tried it', 'text' => '', 'kinds' => ['post'], 'does' => 'keep'], olivia());
 *     Person::current(ada());
 *     $menu = Menu::at(make('post', ['title' => 'Tea'], ada())->url());
 *     [$menu->buttons()[0]['title'], $menu->buttons()[0]['isOn'], Menu::at('/posts')->buttons()]  →  ['Tried it', false, []]
 */
return function (Menu $menu): array {
    $idea = $menu->part ?? $menu->idea;
    return $idea ? array_values(array_filter(array_map(static fn ($button) => Button::entry($button, $idea), Button::on($idea, $menu->person)))) : [];
};

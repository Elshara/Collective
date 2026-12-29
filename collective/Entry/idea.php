<?php
namespace Collective;

/**
 * Opens an idea: "idea:25". A button that somebody has made does what it does.
 *
 *     $page = make('page', ['title' => 'Tea room'], olivia());
 *     Person::current(ada());
 *     [Entry::idea(Menu::at('/'), "$page->id")['address'], Entry::idea(Menu::at('/'), '999999')]  →  [$page->url(), null]
 */
return function (Menu $menu, string $id): ?array {
    $idea = Idea::get((int) $id);
    if (! $idea || $idea->state === 'deleted' || ! $menu->person->sees($idea)) { return null; }
    if ($idea->kind === 'action') { return Button::entry($idea, $menu->idea); }
    // A toolbar inside of another one, or in a menu, is a menu there
    if ($idea->kind === 'toolbar') { return ['isLater' => true] + (array) $menu->entry("menu:own/menu/$idea->id"); }
    $address = $idea->leads();
    if (! $address) { return null; }
    return ['title' => $idea->headline(60), 'icon' => (string) ($idea->icon ?: $idea->word()->icon), 'says' => $idea->state === 'draft' ? t('not published yet') : $idea->word()->called('One'), 'address' => $address, 'isHere' => $menu->idea?->id === $idea->id];
};

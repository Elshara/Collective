<?php
namespace Collective;

/**
 * The buttons on each idea of a format, and one more.
 *
 *     make('action', ['title' => 'Tried it', 'text' => '', 'kinds' => ['event'], 'does' => 'keep'], olivia());
 *     Person::current(olivia());
 *     array_column(array_filter(Menu::at('/')->holds('format/buttons/event'), 'is_array'), 'title')  →  ['Tried it', 'One more button']
 */
return function (Menu $menu, string $name): array {
    $person = $menu->person;
    if (! $person->may('publish', 'action') || ! Kinds::exists($name)) { return []; }
    $buttons = array_filter(Find::kind('action', ['states' => ['public', 'draft'], 'sort' => 'oldest'], $person)->ideas(200), static fn ($button) => ! $button->place && in_array($name, (array) $button->kinds, true) && $person->may('edit', $button));
    return [
        ...array_map(static fn ($button) => ['title' => $button->headline(60), 'icon' => (string) ($button->icon ?: 'mouse-pointer-click'), 'says' => $button->state === 'draft' ? t('not finished yet') : Button::says($button), 'address' => "/do/edit?about=$button->id", 'asks' => true], array_values($buttons)),
        '-', $menu->entry("add:action?kinds=$name", ['title' => t('One more button'), 'icon' => 'plus']),
    ];
};

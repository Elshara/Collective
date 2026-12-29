<?php
namespace Collective;

/**
 * Every button that somebody has built and that the person may change.
 *
 *     $button = make('action', ['title' => 'Tried it', 'text' => '', 'kinds' => ['event'], 'does' => 'keep'], olivia());
 *     Person::current(olivia());
 *     array_column(Menu::at('/')->holds('actions/buttons'), 'address', 'title')  →  ['Tried it' => "/do/edit?about=$button->id"]
 *     Person::current(ada());
 *     Menu::at('/')->holds('actions/buttons')  →  []
 */
return function (Menu $menu): array {
    $person = $menu->person;
    $buttons = $person->may('publish', 'action') ? array_filter(Find::kind('action', ['states' => ['public', 'draft'], 'sort' => 'title'], $person)->ideas(100), static fn ($button) => $person->may('edit', $button)) : [];
    return array_map(static function ($button) {
        $on = implode(', ', array_map(static fn ($kind) => (string) Kinds::find((string) $kind)?->called('Section'), (array) $button->kinds)) ?: (string) Idea::get((int) $button->place)?->headline(40);
        return ['title' => $button->headline(60), 'icon' => (string) ($button->icon ?: 'mouse-pointer-click'), 'says' => implode(' · ', array_filter([$on, $button->state === 'draft' ? t('not finished yet') : Button::says($button)])), 'address' => "/do/edit?about=$button->id", 'asks' => true];
    }, array_values($buttons));
};

<?php
namespace Collective;

/**
 * Returns what the person has begun and not finished: their drafts, and questions that they have answered only in part.
 *
 *     Person::current(ada());
 *     Menu::at('/')->begun()  →  []
 *     $draft = make('post', ['title' => 'Tea', 'state' => 'draft'], ada());
 *     [Menu::at('/')->begun()[0]['title'], Menu::at('/')->begun()[0]['address'], Menu::at('/')->begun()[0]['asks']]  →  ['Tea', "/do/edit?about=$draft->id", true]
 */
return function (Menu $menu, int $most = 5): array {
    $person = $menu->person;
    if (! $person->id) { return []; }
    $drafts = (new Find(['person' => $person->id, 'loose' => true, 'states' => ['draft'], 'sort' => 'active'], $person))->ideas($most);
    $begun = array_map(static fn ($draft) => ['title' => $draft->headline(50), 'icon' => (string) $draft->word()->icon, 'says' => $draft->word()->called('One'), 'address' => "/do/edit?about=$draft->id", 'asks' => true], array_values($drafts));
    foreach (array_slice(Wizard::waiting($person), 0, $most) as $one) { $begun[] = ['title' => $one['title'], 'icon' => (string) Actions::get($one['action'])->icon, 'says' => t('what you have said so far is kept'), 'address' => "/do/$one[action]?walk=$one[code]", 'asks' => true]; }
    return $begun;
};

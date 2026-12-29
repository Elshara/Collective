<?php
namespace Collective;

/**
 * Leads to the list of everything of one format: "kind:event".
 *
 *     Person::current(ada());
 *     [Entry::kind(Menu::at('/'), 'event')['title'], Entry::kind(Menu::at('/'), 'smell')]  →  ['Events', null]
 *     [Entry::kind(Menu::at('/events'), 'event')['isHere'], Entry::kind(Menu::at('/'), 'event')['isHere']]  →  [true, false]
 */
return function (Menu $menu, string $name): ?array {
    $kind = Kinds::find($name);
    if (! $kind || Kind::isFormat($kind) && ! Kind::isOn($kind) || ! $menu->person->may('see', $name) || ! Page::opens("/$kind->address")) { return null; }
    return ['title' => $kind->called('Section'), 'icon' => (string) $kind->icon, 'says' => Kind::about($kind), 'address' => "/$kind->address", 'isHere' => strtok($menu->of, '?#') === "/$kind->address"];
};

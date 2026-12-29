<?php
namespace Collective;

/**
 * Begins something new: "add:event", or in a place "add:photo?place=25".
 *
 *     Person::current(ada());
 *     $menu = Menu::at('/');
 *     [Entry::add($menu, 'event')['title'], Entry::add($menu, 'event')['asks'], Entry::add($menu, 'news'), Entry::add($menu, 'smell')]  →  ['Event', true, null, null]
 */
return function (Menu $menu, string $name, array $given = []): ?array {
    $kind = Kinds::find($name);
    $address = $kind ? Kind::adds($kind, Idea::get((int) ($given['place'] ?? 0)), $menu->person, array_diff_key($given, ['place' => 0])) : null;
    return $address === null ? null : ['title' => $kind->called('One'), 'icon' => (string) $kind->icon, 'says' => Kind::about($kind, 160), 'also' => implode(' ', (array) $kind->also), 'address' => $address, 'asks' => true];
};
